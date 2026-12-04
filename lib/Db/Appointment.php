<?php

declare(strict_types=1);

namespace OCA\Attendance\Db;

use JsonSerializable;
use OCP\AppFramework\Db\Entity;

/**
 * @method int getId()
 * @method void setId(int $id)
 * @method string getName()
 * @method void setName(string $name)
 * @method string|null getDescription()
 * @method void setDescription(?string $description)
 * @method string getStartDatetime()
 * @method void setStartDatetime(string $startDatetime)
 * @method string getEndDatetime()
 * @method void setEndDatetime(string $endDatetime)
 * @method string getCreatedBy()
 * @method void setCreatedBy(string $createdBy)
 * @method string getCreatedAt()
 * @method void setCreatedAt(string $createdAt)
 * @method string getUpdatedAt()
 * @method void setUpdatedAt(string $updatedAt)
 * @method int getIsActive()
 * @method void setIsActive(int $isActive)
 * @method string|null getVisibleUsers()
 * @method void setVisibleUsers(?string $visibleUsers)
 * @method string|null getVisibleGroups()
 * @method void setVisibleGroups(?string $visibleGroups)
 * @method string|null getVisibleTeams()
 * @method void setVisibleTeams(?string $visibleTeams)
 * @method string|null getOrganizers()
 * @method string|null getCalendarUri()
 * @method void setCalendarUri(?string $calendarUri)
 * @method string|null getCalendarEventUid()
 * @method void setCalendarEventUid(?string $calendarEventUid)
 * @method void setCalendarId(?int $calendarId)
 * @method string|null getSeriesId()
 * @method void setSeriesId(?string $seriesId)
 * @method int|null getSeriesPosition()
 * @method void setSeriesPosition(?int $seriesPosition)
 * @method bool|null getSendNotification()
 * @method void setSendNotification(bool $sendNotification)
 * @method string|null getClosedAt()
 * @method void setClosedAt(?string $closedAt)
 * @method string|null getCancelledAt()
 * @method void setCancelledAt(?string $cancelledAt)
 * @method void setCancelReason(?string $cancelReason)
 * @method string|null getResponseDeadline()
 * @method void setResponseDeadline(?string $responseDeadline)
 * @method string|null getLocation()
 * @method void setLocation(?string $location)
 * @method int|null getCategoryId()
 * @method void setCategoryId(?int $categoryId)
 * @method bool getCreateTalkRoom()
 * @method void setCreateTalkRoom(bool $createTalkRoom)
 * @method string|null getTalkRoomToken()
 * @method void setTalkRoomToken(?string $talkRoomToken)
 * @method bool|null getAllowMaybe()
 * @method void setAllowMaybe(?bool $allowMaybe)
 * @method int|null getMaxAttendees()
 * @method void setMaxAttendees(?int $maxAttendees)
 * @method bool getWaitlistEnabled()
 * @method void setWaitlistEnabled(bool $waitlistEnabled)
 * @method void setAllDay(bool $allDay)
 * @method void setIsPublic(bool $isPublic)
 * @method string|null getPublicDescription()
 * @method void setPublicDescription(?string $publicDescription)
 */
class Appointment extends Entity implements JsonSerializable {
	use DatetimeFormatTrait;
	protected string $name = '';
	protected ?string $description = '';
	protected string $startDatetime = '';
	protected string $endDatetime = '';
	protected string $createdBy = '';
	protected string $createdAt = '';
	protected string $updatedAt = '';
	protected int $isActive = 1;
	protected ?string $visibleUsers = null;
	protected ?string $visibleGroups = null;
	protected ?string $visibleTeams = null;
	protected ?string $organizers = null;
	protected ?string $calendarUri = null;
	protected ?string $calendarEventUid = null;
	protected ?int $calendarId = null;
	protected ?string $seriesId = null;
	protected ?int $seriesPosition = null;
	protected ?bool $sendNotification = false;
	protected ?string $closedAt = null;
	protected ?string $cancelledAt = null;
	protected ?string $cancelReason = null;
	protected ?string $responseDeadline = null;
	protected ?string $location = null;
	protected ?int $categoryId = null;
	protected ?bool $createTalkRoom = false;
	protected ?string $talkRoomToken = null;
	protected ?bool $allowMaybe = null;
	protected ?int $maxAttendees = null;
	protected ?bool $waitlistEnabled = true;
	protected ?bool $allDay = false;
	protected ?bool $isPublic = false;
	protected ?string $publicDescription = null;

	public function __construct() {
		$this->addType('id', 'integer');
		$this->addType('name', 'string');
		$this->addType('description', 'string');
		$this->addType('startDatetime', 'string');
		$this->addType('endDatetime', 'string');
		$this->addType('createdBy', 'string');
		$this->addType('createdAt', 'string');
		$this->addType('updatedAt', 'string');
		$this->addType('isActive', 'integer');
		$this->addType('visibleUsers', 'string');
		$this->addType('visibleGroups', 'string');
		$this->addType('visibleTeams', 'string');
		$this->addType('organizers', 'string');
		$this->addType('calendarUri', 'string');
		$this->addType('calendarEventUid', 'string');
		$this->addType('calendarId', 'integer');
		$this->addType('seriesId', 'string');
		$this->addType('seriesPosition', 'integer');
		$this->addType('sendNotification', 'boolean');
		$this->addType('closedAt', 'string');
		$this->addType('cancelledAt', 'string');
		$this->addType('cancelReason', 'string');
		$this->addType('responseDeadline', 'string');
		$this->addType('location', 'string');
		$this->addType('categoryId', 'integer');
		$this->addType('createTalkRoom', 'boolean');
		$this->addType('talkRoomToken', 'string');
		$this->addType('allowMaybe', 'boolean');
		$this->addType('maxAttendees', 'integer');
		$this->addType('waitlistEnabled', 'boolean');
		$this->addType('allDay', 'boolean');
		$this->addType('isPublic', 'boolean');
		$this->addType('publicDescription', 'string');
	}

	#[\Override]
	public function jsonSerialize(): array {
		return [
			'id' => $this->getId(),
			'name' => $this->getName(),
			// Nullable column, but AttendanceAppointmentData promises a string.
			'description' => $this->getDescription() ?? '',
			'startDatetime' => $this->formatDatetimeToUtc($this->getStartDatetime()),
			'endDatetime' => $this->formatDatetimeToUtc($this->getEndDatetime()),
			'createdBy' => $this->getCreatedBy(),
			'createdAt' => $this->formatDatetimeToUtc($this->getCreatedAt()),
			'updatedAt' => $this->formatDatetimeToUtc($this->getUpdatedAt()),
			'isActive' => $this->getIsActive(),
			'visibleUsers' => $this->parseJsonField($this->getVisibleUsers()),
			'visibleGroups' => $this->parseJsonField($this->getVisibleGroups()),
			'visibleTeams' => $this->parseJsonField($this->getVisibleTeams()),
			'organizers' => $this->getOrganizersList(),
			'calendarUri' => $this->getCalendarUri(),
			'calendarEventUid' => $this->getCalendarEventUid(),
			'seriesId' => $this->getSeriesId(),
			'seriesPosition' => $this->getSeriesPosition(),
			'sendNotification' => (bool)$this->getSendNotification(),
			'closedAt' => $this->formatDatetimeToUtc($this->getClosedAt()),
			'cancelledAt' => $this->formatDatetimeToUtc($this->getCancelledAt()),
			'cancelReason' => $this->getCancelReason(),
			'responseDeadline' => $this->formatDatetimeToUtc($this->getResponseDeadline()),
			'location' => $this->getLocation(),
			'categoryId' => $this->getCategoryId(),
			'createTalkRoom' => $this->getCreateTalkRoom(),
			'talkRoomToken' => $this->getTalkRoomToken(),
			// Tri-state in the column, resolved against the instance default
			// before it reaches a client — see AppointmentService::serializeAppointment().
			'allowMaybe' => $this->getAllowMaybe(),
			'maxAttendees' => $this->getMaxAttendees(),
			'waitlistEnabled' => $this->getWaitlistEnabled(),
			'isAllDay' => $this->isAllDay(),
			'isPublic' => $this->isPublic(),
			'publicDescription' => $this->getPublicDescription(),
		];
	}

	/** @var list<string>|null memoized decoded organizers — the list endpoints
	 * call getOrganizersList() several times per appointment (visibility,
	 * myPermissions, serialization); decode once per entity. */
	private ?array $organizersListCache = null;

	public function setOrganizers(?string $organizers): void {
		$this->organizersListCache = null;
		$this->setter('organizers', [$organizers]);
	}

	/**
	 * Organizer user IDs of this appointment.
	 *
	 * @return list<string>
	 */
	public function getOrganizersList(): array {
		return $this->organizersListCache
			// Numeric user IDs come back as JSON numbers (normalizeOrganizers() uses array_keys()).
			??= array_values(array_map(
				static fn (mixed $id): string => is_scalar($id) ? (string)$id : '',
				$this->parseJsonField($this->getOrganizers()),
			));
	}

	/** Calendar the linked event lives in; the sync matches by it, NULL means no sync. */
	public function getCalendarId(): ?int {
		return $this->calendarId;
	}

	public function getCancelReason(): ?string {
		return $this->cancelReason;
	}

	public function isClosed(): bool {
		return $this->getClosedAt() !== null;
	}

	public function isCancelled(): bool {
		return $this->getCancelledAt() !== null;
	}

	/**
	 * Over, i.e. past its end — the same cut AppointmentMapper::findPast()
	 * makes in SQL. An appointment that is currently running is not past.
	 */
	public function isPast(): bool {
		return $this->getEndDatetime() < gmdate('Y-m-d H:i:s');
	}

	public function isAllDay(): bool {
		return (bool)$this->allDay;
	}

	/** Released for the public website feed. */
	public function isPublic(): bool {
		return (bool)$this->isPublic;
	}

	/**
	 * First and last day of an all-day appointment, as midnights in $zone.
	 * Start and end are midnights in the creator's zone; reading them half a
	 * day inwards keeps the days right for a reader in another zone.
	 *
	 * @return array{0: \DateTimeImmutable, 1: \DateTimeImmutable}
	 */
	public function allDaySpan(\DateTimeZone $zone): array {
		$first = self::allDayAnchor($this->getStartDatetime())->setTimezone($zone)->setTime(0, 0);
		$last = (new \DateTimeImmutable($this->getEndDatetime(), new \DateTimeZone('UTC')))
			->modify('-12 hours')->setTimezone($zone)->setTime(0, 0);

		return [$first, $last < $first ? $first : $last];
	}

	/**
	 * Midnights in $zone the whole days start and end at: the first day's and
	 * the one after the last day, as iCal wants DTEND.
	 *
	 * @return array{0: \DateTimeImmutable, 1: \DateTimeImmutable}
	 */
	public function allDayBounds(\DateTimeZone $zone): array {
		[$first, $last] = $this->allDaySpan($zone);

		return [$first, $last->modify('+1 day')];
	}

	/**
	 * Midday of the first day of an all-day start: the creator's midnight read
	 * half a day inwards, which names the same day in every zone.
	 */
	public static function allDayAnchor(string $utcStart): \DateTimeImmutable {
		return (new \DateTimeImmutable($utcStart, new \DateTimeZone('UTC')))->modify('+12 hours');
	}

	/**
	 * Take the flag from an edit. A client that does not know it sends null and
	 * keeps whole days only by leaving the times alone.
	 */
	public function updateAllDay(?bool $requested, bool $timesUnchanged): void {
		$this->setAllDay($requested ?? ($this->isAllDay() && $timesUnchanged));
	}

	/**
	 * The same days named from another zone are no change: keep the midnights
	 * $before was entered with, so nobody is told the appointment moved.
	 */
	public function keepMidnightsOfSameDays(Appointment $before, \DateTimeZone $zone): void {
		if ($this->isAllDay() && $before->isAllDay() && $this->allDaySpan($zone) == $before->allDaySpan($zone)) {
			$this->setStartDatetime($before->getStartDatetime());
			$this->setEndDatetime($before->getEndDatetime());
		}
	}

	/**
	 * Pin an all-day appointment to midnights in $zone, the end being the
	 * midnight after its last day.
	 */
	public function alignAllDay(\DateTimeZone $zone): void {
		[$start, $end] = $this->allDayBounds($zone);
		$utc = new \DateTimeZone('UTC');
		$this->setStartDatetime($start->setTimezone($utc)->format('Y-m-d H:i:s'));
		$this->setEndDatetime($end->setTimezone($utc)->format('Y-m-d H:i:s'));
	}

	/**
	 * Parse JSON field to array, return empty array if null or invalid
	 */
	private function parseJsonField(?string $field): array {
		if ($field === null || $field === '') {
			return [];
		}
		$decoded = json_decode($field, true);
		if (!is_array($decoded)) {
			return [];
		}
		return $decoded;
	}

}
