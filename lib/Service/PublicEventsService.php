<?php

declare(strict_types=1);

namespace OCA\Attendance\Service;

use OCA\Attendance\Db\Appointment;
use OCA\Attendance\Db\AppointmentMapper;
use OCA\Attendance\Db\CategoryMapper;
use OCP\IConfig;
use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\L10N\IFactory;

/**
 * The appointments organizers released for a public website. Nothing else
 * leaves through here: no answers, no people, no internal description and no
 * link into the app.
 *
 * @psalm-import-type AttendancePublicEvent from \OCA\Attendance\ResponseDefinitions
 * @psalm-import-type AttendancePublicEvents from \OCA\Attendance\ResponseDefinitions
 * @psalm-import-type AttendancePublicEventsUrls from \OCA\Attendance\ResponseDefinitions
 */
class PublicEventsService {
	public const MAX_LIMIT = 200;

	public function __construct(
		private AppointmentMapper $appointmentMapper,
		private CategoryMapper $categoryMapper,
		private ConfigService $configService,
		private TimezoneService $timezoneService,
		private IcalService $icalService,
		private IFactory $l10nFactory,
		private IConfig $config,
		private IURLGenerator $urlGenerator,
	) {
	}

	public function isEnabled(): bool {
		return $this->configService->isPublicEventsEnabled();
	}

	/**
	 * @return list<Appointment>
	 */
	public function findEvents(?int $categoryId, int $limit): array {
		return $this->appointmentMapper->findPublicUpcoming($categoryId, max(1, min($limit, self::MAX_LIMIT)));
	}

	/**
	 * @param list<Appointment> $appointments
	 * @return AttendancePublicEvents
	 */
	public function toJson(array $appointments, IL10N $l): array {
		$categoryNames = [];
		foreach ($this->categoryMapper->findAll() as $category) {
			$categoryNames[$category->getId()] = $category->getName();
		}

		return [
			'events' => array_map(
				fn (Appointment $appointment): array => $this->serializeEvent($appointment, $categoryNames),
				$appointments,
			),
			// So a website shows the app's wording without shipping translations of its own.
			'labels' => [
				'cancelled' => $l->t('Cancelled'),
				'allDay' => $l->t('All day'),
				// TRANSLATORS: Shown on a public website in place of the list of appointments when none are coming up.
				'empty' => $l->t('No upcoming appointments'),
			],
		];
	}

	/**
	 * @param list<Appointment> $appointments
	 */
	public function toIcs(array $appointments, IL10N $l): string {
		return $this->icalService->generatePublicFeed($appointments, $l);
	}

	/**
	 * The language a website asked for, as a web tag (`de-DE`) or Nextcloud's
	 * own (`de_DE`), else the instance default: visitors have no account
	 * whose language could decide.
	 */
	public function language(?string $lang): IL10N {
		if ($lang !== null) {
			$lang = str_replace('-', '_', $lang);
			foreach ([$lang, explode('_', $lang)[0]] as $candidate) {
				if ($this->l10nFactory->languageExists('attendance', $candidate)) {
					return $this->l10nFactory->get('attendance', $candidate);
				}
			}
		}

		return $this->l10nFactory->get('attendance', $this->config->getSystemValueString('default_language', 'en'));
	}

	/**
	 * @return AttendancePublicEventsUrls
	 */
	public function urls(): array {
		return [
			'json' => $this->urlGenerator->linkToRouteAbsolute('attendance.public_events.index'),
			'ics' => $this->urlGenerator->linkToRouteAbsolute('attendance.public_events.ics'),
			'script' => $this->urlGenerator->getAbsoluteURL($this->urlGenerator->linkTo('attendance', 'js/attendance-embed.js')),
		];
	}

	/**
	 * Times in the zone the appointment was entered in, so a concert at 7 pm
	 * reads 7 pm wherever the website is opened. Whole days are bare dates,
	 * the end being the last day itself.
	 *
	 * @param array<int, string> $categoryNames
	 * @return AttendancePublicEvent
	 */
	private function serializeEvent(Appointment $appointment, array $categoryNames): array {
		$zone = $this->timezoneService->ofCreator($appointment);
		if ($appointment->isAllDay()) {
			[$first, $last] = $appointment->allDaySpan($zone);
			$start = $first->format('Y-m-d');
			$end = $last->format('Y-m-d');
		} else {
			$utc = new \DateTimeZone('UTC');
			$start = (new \DateTimeImmutable($appointment->getStartDatetime(), $utc))->setTimezone($zone)->format(\DATE_ATOM);
			$end = (new \DateTimeImmutable($appointment->getEndDatetime(), $utc))->setTimezone($zone)->format(\DATE_ATOM);
		}
		$categoryId = $appointment->getCategoryId();

		return [
			'id' => $appointment->getId(),
			'title' => $appointment->getName(),
			'start' => $start,
			'end' => $end,
			'allDay' => $appointment->isAllDay(),
			'timeZone' => $zone->getName(),
			'location' => $appointment->getLocation(),
			'category' => $categoryId !== null ? ($categoryNames[$categoryId] ?? null) : null,
			'description' => $appointment->getPublicDescription(),
			'cancelled' => $appointment->isCancelled(),
		];
	}
}
