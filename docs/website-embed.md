# Appointments on your website

Organizers tick **Show on the website** on an appointment (optionally with a
text for the website); the app then publishes it in a public feed. An admin
switches the feed on under *Administration settings → Attendance → Website*,
where the snippet and the feed addresses are ready to copy.

Only upcoming appointments that are ticked appear, with title, time, location,
category and the website text. Cancelled ones stay listed and are marked as
cancelled; the reason is not shown. Answers, people, the internal description
and links into Nextcloud never leave through the feed. Who may tick the box is
the *May show appointments on the website* permission.

## Embed snippet

Paste it where the list belongs, e.g. on a static "Appointments" page:

```html
<div class="attendance-events" data-feed="https://cloud.example.org/apps/attendance/public/events.json">
  <a href="https://cloud.example.org/apps/attendance/public/events.ics">Our appointments as a calendar</a>
</div>
<script src="https://cloud.example.org/apps/attendance/js/attendance-embed.js" defer></script>
```

The snippet from the settings has an empty container. Whatever you put inside
(like the link above) stays in place if the feed cannot be loaded, or without
JavaScript. Several containers on one page work.

| Attribute | Effect |
|-----------|--------|
| `data-feed` | Address of the JSON feed (required) |
| `data-limit` | At most this many appointments (1–200, default 50) |
| `data-category` | Only appointments of this category id |
| `data-lang` | Language of dates and labels; defaults to the page's `lang` |
| `data-heading` | Heading tag for titles, `h2`–`h6` (default `h3`) |
| `data-styles="none"` | Skip the built-in styles |

Times are shown in the zone the appointment was entered in, so a concert at
7 pm reads 7 pm wherever the page is opened.

### Styling

The built-in styles have zero specificity (`:where()`), so any rule of the
website wins. The markup:

```text
ul.attendance-events__list
  li.attendance-events__item(.attendance-events__item--cancelled)
    time.attendance-events__date > span.attendance-events__day + span.attendance-events__month
    div.attendance-events__body
      h3.attendance-events__title > span.attendance-events__name + span.attendance-events__badge
      p.attendance-events__when
      p.attendance-events__where
      p.attendance-events__category
      p.attendance-events__description
p.attendance-events__empty   (no upcoming appointments)
```

## Feeds

Both answer without a login and take `category`, `limit` and `lang`.

- `GET /apps/attendance/public/events.json` — readable from any origin, for
  websites that build the list themselves. Fields per event: `id`, `title`,
  `start`, `end` (ISO 8601 with offset; bare dates for all-day appointments,
  `end` being the last day), `allDay`, `timeZone`, `location`, `category`,
  `description`, `cancelled`. `labels` carries the app's wording for
  "Cancelled", "All day" and the empty list. The schema is in `openapi.json`.
- `GET /apps/attendance/public/events.ics` — iCal, for calendar apps and
  website plugins that read iCal.

Both return 404 while the feed is switched off and are cached for a minute.
