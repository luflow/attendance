<?php

declare(strict_types=1);

namespace OCA\Attendance\Activity;

use OCA\Attendance\Activity\Setting\ResponsesSetting;
use OCA\Attendance\Service\PermissionService;
use OCP\Activity\Exceptions\UnknownActivityException;
use OCP\Activity\IEvent;
use OCP\Activity\IProvider;
use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\L10N\IFactory;

/**
 * Renders the appointment events published via OCP\Activity\IManager. Used
 * both for the activity stream/digest email and — through the "activity"
 * app's own notifier — for push, whenever that app is enabled. See
 * NotificationService for the direct-notification fallback used when it
 * isn't. Responses are published by ResponseActivityListener.
 */
final class Provider implements IProvider {
	private const KNOWN_TYPES = [
		'appointment_cancelled',
		'appointment_reactivated',
		'booking_confirmed',
		'booking_declined',
		'appointments_series_updated',
		ResponsesSetting::IDENTIFIER,
	];

	private const NAME_PLACEHOLDER = '{appointment}';

	public function __construct(
		private IFactory $l10nFactory,
		private IURLGenerator $urlGenerator,
		private EventMessages $eventMessages,
		private PermissionService $permissionService,
	) {
	}

	#[\Override]
	public function parse($language, IEvent $event, ?IEvent $previousEvent = null): IEvent {
		if ($event->getApp() !== 'attendance' || !in_array($event->getType(), self::KNOWN_TYPES, true)) {
			throw new UnknownActivityException();
		}

		$l = $this->l10nFactory->get('attendance', $language);
		$params = $event->getSubjectParameters();
		$userId = $event->getAffectedUser();
		// Rendered per reader, so a comment only reaches those allowed to read comments.
		if (!$this->permissionService->canSeeComments($userId)) {
			unset($params['comment']);
		}

		$rendered = $this->render($l, $event, $params, $userId);

		$event->setParsedSubject($rendered['subject']);
		$event->setParsedMessage($rendered['message']);
		$event->setIcon($this->urlGenerator->getAbsoluteURL(
			$this->urlGenerator->imagePath('attendance', 'app-dark.svg')
		));
		$this->linkAppointmentName($l, $event, $params, $userId);

		return $event;
	}

	/**
	 * @param array<array-key, mixed> $params
	 * @return array{subject: string, message: string}
	 */
	private function render(IL10N $l, IEvent $event, array $params, string $userId): array {
		return match ($event->getType()) {
			'appointment_cancelled' => $this->eventMessages->forCancelled($l, $params, $userId),
			'appointment_reactivated' => $this->eventMessages->forReactivated($l, $params, $userId),
			'booking_confirmed' => $this->eventMessages->forBookingConfirmed($l, $params, $userId),
			'booking_declined' => $this->eventMessages->forBookingDeclined($l, $params, $userId),
			'appointments_series_updated' => $this->eventMessages->forSeriesUpdated($l, $params),
			ResponsesSetting::IDENTIFIER => $this->eventMessages->forResponseChange($l, $event->getSubject(), $params),
		};
	}

	/**
	 * The activity app shows a link only on a rich parameter, never the event's own (issue #370).
	 *
	 * @param array<array-key, mixed> $params
	 */
	private function linkAppointmentName(IL10N $l, IEvent $event, array $params, string $userId): void {
		$nameKey = $event->getType() === ResponsesSetting::IDENTIFIER ? 'appointmentName' : 'name';
		$name = (string)($params[$nameKey] ?? '');
		$link = $event->getLink();
		if ($event->getObjectType() !== 'appointment' || $name === '' || $link === '') {
			return;
		}

		$subject = $this->render($l, $event, [$nameKey => self::NAME_PLACEHOLDER] + $params, $userId)['subject'];
		// A brace in a display name could read as a second, undefined placeholder.
		if (substr_count($subject, '{') !== 1 || !str_contains($subject, self::NAME_PLACEHOLDER)) {
			return;
		}

		$event->setRichSubject($subject, [
			'appointment' => [
				'type' => 'highlight',
				'id' => (string)$event->getObjectId(),
				'name' => $name,
				'link' => $link,
			],
		]);
	}
}
