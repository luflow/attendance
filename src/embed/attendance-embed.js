// Usage and options: docs/website-embed.md. Must stay free of imports from Nextcloud or the app.
import styles from './attendance-embed.css?inline'

const STYLE_ID = 'attendance-events-styles'

function element(tag, className, text) {
	const node = document.createElement(tag)
	node.className = className
	if (text) node.textContent = text
	return node
}

function languageOf(container) {
	return container.dataset.lang
		|| container.closest('[lang]')?.getAttribute('lang')
		|| navigator.language
		|| 'en'
}

function localeOf(language) {
	try {
		return Intl.DateTimeFormat.supportedLocalesOf(language)[0]
	} catch {
		return undefined
	}
}

// A list uses a handful of zone/option pairs, and building a formatter is the costly part.
function formatterCache(locale) {
	const cache = new Map()
	return (timeZone, options) => {
		const key = timeZone + JSON.stringify(options)
		if (!cache.has(key)) {
			try {
				cache.set(key, new Intl.DateTimeFormat(locale, { ...options, timeZone }))
			} catch {
				// A zone this browser does not know yet: the visitor's own is the best guess.
				cache.set(key, new Intl.DateTimeFormat(locale, options))
			}
		}
		return cache.get(key)
	}
}

function range(format, start, end) {
	return format.formatRange
		? format.formatRange(start, end)
		: `${format.format(start)} – ${format.format(end)}`
}

// Whole days come as bare dates; noon UTC keeps them on that day when formatted in UTC.
function dayOf(date) {
	return new Date(`${date}T12:00:00Z`)
}

function whenOf(event, start, end, labels, formatter, timeZone) {
	const options = { weekday: 'short', day: 'numeric', month: 'long' }
	const year = formatter(timeZone, { year: 'numeric' })
	if (year.format(start) !== year.format(new Date())) {
		options.year = 'numeric'
	}

	if (event.allDay) {
		return `${range(formatter(timeZone, options), start, end)} · ${labels.allDay}`
	}
	return range(formatter(timeZone, { ...options, hour: 'numeric', minute: '2-digit' }), start, end)
}

function renderEvent(event, labels, formatter, heading) {
	const timeZone = event.allDay ? 'UTC' : event.timeZone
	const start = event.allDay ? dayOf(event.start) : new Date(event.start)
	const end = event.allDay ? dayOf(event.end) : new Date(event.end)

	const item = element('li', 'attendance-events__item')
	if (event.cancelled) item.classList.add('attendance-events__item--cancelled')

	const date = element('time', 'attendance-events__date')
	date.dateTime = event.start
	date.append(
		element('span', 'attendance-events__day', formatter(timeZone, { day: 'numeric' }).format(start)),
		element('span', 'attendance-events__month', formatter(timeZone, { month: 'short' }).format(start)),
	)

	const title = element(heading, 'attendance-events__title')
	title.append(element('span', 'attendance-events__name', event.title))
	if (event.cancelled) title.append(' ', element('span', 'attendance-events__badge', labels.cancelled))

	const body = element('div', 'attendance-events__body')
	body.append(title, element('p', 'attendance-events__when', whenOf(event, start, end, labels, formatter, timeZone)))
	if (event.location) body.append(element('p', 'attendance-events__where', event.location))
	if (event.category) body.append(element('p', 'attendance-events__category', event.category))
	if (event.description) body.append(element('p', 'attendance-events__description', event.description))

	item.append(date, body)
	return item
}

async function load(container) {
	if (container.dataset.attendanceLoaded) return
	container.dataset.attendanceLoaded = 'true'

	const language = languageOf(container)
	const url = new URL(container.dataset.feed, document.baseURI)
	url.searchParams.set('lang', language)
	for (const key of ['limit', 'category']) {
		if (container.dataset[key]) url.searchParams.set(key, container.dataset[key])
	}
	const heading = /^h[2-6]$/.test(container.dataset.heading ?? '') ? container.dataset.heading : 'h3'

	container.setAttribute('aria-busy', 'true')
	try {
		const response = await fetch(url)
		if (!response.ok) throw new Error(`HTTP ${response.status}`)
		const { events, labels } = await response.json()

		if (events.length === 0) {
			container.replaceChildren(element('p', 'attendance-events__empty', labels.empty))
			return
		}
		const formatter = formatterCache(localeOf(language))
		const list = element('ul', 'attendance-events__list')
		list.append(...events.map((event) => renderEvent(event, labels, formatter, heading)))
		container.replaceChildren(list)
	} catch (error) {
		console.warn('Attendance: could not load the appointments', error)
	} finally {
		container.removeAttribute('aria-busy')
	}
}

function init() {
	const containers = [...document.querySelectorAll('.attendance-events[data-feed]')]
	if (!document.getElementById(STYLE_ID) && containers.some((container) => container.dataset.styles !== 'none')) {
		const style = element('style', '', styles)
		style.id = STYLE_ID
		// First in <head>, so the website's own stylesheets come later and win.
		document.head.prepend(style)
	}
	containers.forEach(load)
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', init)
} else {
	init()
}
