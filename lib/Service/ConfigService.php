<?php

declare(strict_types=1);

namespace OCA\Attendance\Service;

use OCP\Config\IUserConfig;
use OCP\IAppConfig;

/**
 * Centralized configuration service for the Attendance app.
 * Handles all app-level settings including whitelisted groups and reminder configuration.
 */
class ConfigService {
	private const APP_ID = 'attendance';
	public const DEFAULT_PUSH_PROXY_SERVER = 'https://push.anwesenheit.app';
	public const VALID_REMINDER_TARGETS = ['non_responders', 'maybe', 'both'];

	public const RESPONSE_SUMMARY_MODE_NONE = 'none';
	public const RESPONSE_SUMMARY_MODE_SPECIFIC = 'specific';
	public const RESPONSE_SUMMARY_MODE_ALL = 'all';
	/** Teams have no "all" mode: unlike Nextcloud groups, there is no cheap way to enumerate every team. */
	public const RESPONSE_SUMMARY_GROUP_MODES = [self::RESPONSE_SUMMARY_MODE_NONE, self::RESPONSE_SUMMARY_MODE_SPECIFIC, self::RESPONSE_SUMMARY_MODE_ALL];
	public const RESPONSE_SUMMARY_TEAM_MODES = [self::RESPONSE_SUMMARY_MODE_NONE, self::RESPONSE_SUMMARY_MODE_SPECIFIC];

	private IAppConfig $appConfig;
	private IUserConfig $userConfig;

	public function __construct(IAppConfig $appConfig, IUserConfig $userConfig) {
		$this->appConfig = $appConfig;
		$this->userConfig = $userConfig;
	}

	/**
	 * Get whitelisted groups from app config.
	 * If no groups are configured, returns empty array (meaning all groups are allowed).
	 *
	 * @return list<string> List of group IDs
	 */
	public function getWhitelistedGroups(): array {
		return $this->getStringList('whitelisted_groups');
	}

	/**
	 * Set whitelisted groups in app config.
	 *
	 * @param array<string> $groups List of group IDs
	 */
	public function setWhitelistedGroups(array $groups): void {
		$this->appConfig->setValueString(self::APP_ID, 'whitelisted_groups', json_encode($groups, JSON_THROW_ON_ERROR));
	}

	/**
	 * How the response summary groups by Nextcloud group: no sections at all
	 * ('none'), only the configured whitelist ('specific'), or every group
	 * ('all'). With no mode stored yet, derive it from the whitelist so an
	 * upgrade keeps today's behavior — an empty list means no sections, a
	 * non-empty one means specific groups.
	 */
	public function getResponseSummaryGroupsMode(): string {
		return $this->getStoredMode(
			'response_summary_groups_mode',
			self::RESPONSE_SUMMARY_GROUP_MODES,
			empty($this->getWhitelistedGroups()) ? self::RESPONSE_SUMMARY_MODE_NONE : self::RESPONSE_SUMMARY_MODE_SPECIFIC,
		);
	}

	public function setResponseSummaryGroupsMode(string $mode): void {
		$this->setStoredMode('response_summary_groups_mode', $mode, self::RESPONSE_SUMMARY_GROUP_MODES);
	}

	/**
	 * Which groups a list sections by under $mode, or null when every group
	 * does: the admin's list in "specific" mode, otherwise the groups a
	 * restricted appointment names (issue #199), otherwise all or none.
	 * Static so the services sharing it stay testable with a mocked instance.
	 *
	 * @param array<array-key, string> $whitelistedGroups
	 * @param array<array-key, string|int> $restrictionGroups The appointment's own visibility groups
	 * @return ?list<string>
	 */
	public static function sectionGroups(string $mode, array $whitelistedGroups, array $restrictionGroups): ?array {
		if ($mode === self::RESPONSE_SUMMARY_MODE_SPECIFIC) {
			return array_values($whitelistedGroups);
		}

		// A numerically-named group decodes to an int out of the JSON column.
		$restrictionGroups = array_values(array_map('strval', $restrictionGroups));
		if ($restrictionGroups !== []) {
			return $restrictionGroups;
		}

		return $mode === self::RESPONSE_SUMMARY_MODE_ALL ? null : [];
	}

	/**
	 * Check if a group is allowed based on whitelist configuration.
	 * If no whitelist is configured, all groups are allowed.
	 *
	 * @param string $groupId The group ID to check
	 * @return bool True if the group is allowed
	 */
	public function isGroupAllowed(string $groupId): bool {
		$whitelistedGroups = $this->getWhitelistedGroups();

		// If no groups are whitelisted, allow all groups
		if (empty($whitelistedGroups)) {
			return true;
		}

		// Check if group is in whitelist (case-insensitive)
		return in_array(strtolower($groupId), array_map('strtolower', $whitelistedGroups));
	}

	/**
	 * Get whitelisted teams from app config.
	 * If no teams are configured, returns empty array.
	 *
	 * @return list<string> List of team/circle IDs
	 */
	public function getWhitelistedTeams(): array {
		return $this->getStringList('whitelisted_teams');
	}

	/**
	 * @return list<string>
	 */
	private function getStringList(string $key): array {
		return self::onlyStrings(json_decode($this->appConfig->getValueString(self::APP_ID, $key, '[]'), true));
	}

	/**
	 * @return list<string>
	 */
	private static function onlyStrings(mixed $decoded): array {
		return is_array($decoded) ? array_values(array_filter($decoded, 'is_string')) : [];
	}

	/**
	 * Set whitelisted teams in app config.
	 *
	 * @param array<string> $teams List of team/circle IDs
	 */
	public function setWhitelistedTeams(array $teams): void {
		$this->appConfig->setValueString(self::APP_ID, 'whitelisted_teams', json_encode($teams, JSON_THROW_ON_ERROR));
	}

	/**
	 * How the response summary groups by Nextcloud team: no sections at all
	 * ('none') or only the configured whitelist ('specific'). Same
	 * migration rule as the groups mode: derive from the whitelist when no
	 * mode is stored yet.
	 */
	public function getResponseSummaryTeamsMode(): string {
		return $this->getStoredMode(
			'response_summary_teams_mode',
			self::RESPONSE_SUMMARY_TEAM_MODES,
			empty($this->getWhitelistedTeams()) ? self::RESPONSE_SUMMARY_MODE_NONE : self::RESPONSE_SUMMARY_MODE_SPECIFIC,
		);
	}

	public function setResponseSummaryTeamsMode(string $mode): void {
		$this->setStoredMode('response_summary_teams_mode', $mode, self::RESPONSE_SUMMARY_TEAM_MODES);
	}

	/**
	 * Shared read path for the response-summary mode settings: the stored
	 * value if it's still a valid mode, otherwise the migration-implied
	 * default for an install that predates the mode key.
	 *
	 * @param list<string> $validModes
	 */
	private function getStoredMode(string $key, array $validModes, string $impliedDefault): string {
		$mode = $this->appConfig->getValueString(self::APP_ID, $key);
		return in_array($mode, $validModes, true) ? $mode : $impliedDefault;
	}

	/**
	 * Shared write path for the response-summary mode settings.
	 *
	 * @param list<string> $validModes
	 */
	private function setStoredMode(string $key, string $mode, array $validModes): void {
		if (!in_array($mode, $validModes, true)) {
			throw new \InvalidArgumentException("Invalid mode for {$key}: {$mode}");
		}
		$this->appConfig->setValueString(self::APP_ID, $key, $mode);
	}

	/**
	 * Check if reminders are enabled.
	 *
	 * @return bool True if reminders are enabled
	 */
	public function areRemindersEnabled(): bool {
		return $this->appConfig->getValueString(self::APP_ID, 'reminders_enabled', 'no') === 'yes';
	}

	/**
	 * Set reminders enabled status.
	 *
	 * @param bool $enabled Whether reminders should be enabled
	 */
	public function setRemindersEnabled(bool $enabled): void {
		$this->appConfig->setValueString(self::APP_ID, 'reminders_enabled', $enabled ? 'yes' : 'no');
	}

	/**
	 * Get the number of days before an appointment to send reminders.
	 *
	 * @return int Number of days (1-30)
	 */
	public function getReminderDays(): int {
		return (int)$this->appConfig->getValueString(self::APP_ID, 'reminder_days', '7');
	}

	/**
	 * Set the number of days before an appointment to send reminders.
	 *
	 * @param int $days Number of days (will be clamped to 1-30)
	 */
	public function setReminderDays(int $days): void {
		$days = max(1, min(30, $days));
		$this->appConfig->setValueString(self::APP_ID, 'reminder_days', (string)$days);
	}

	/**
	 * Get the reminder frequency in days.
	 * 0 means only remind once, 1-30 means repeat every N days.
	 *
	 * @return int Frequency in days
	 */
	public function getReminderFrequency(): int {
		return (int)$this->appConfig->getValueString(self::APP_ID, 'reminder_frequency', '0');
	}

	/**
	 * Set the reminder frequency in days.
	 *
	 * @param int $frequency Frequency in days (will be clamped to 0-30)
	 */
	public function setReminderFrequency(int $frequency): void {
		$frequency = max(0, min(30, $frequency));
		$this->appConfig->setValueString(self::APP_ID, 'reminder_frequency', (string)$frequency);
	}

	/**
	 * Get the reminder target: who should receive reminders.
	 *
	 * @return string One of 'non_responders', 'maybe', 'both'
	 */
	public function getReminderTarget(): string {
		$target = $this->appConfig->getValueString(self::APP_ID, 'reminder_target', 'non_responders');
		if (!in_array($target, self::VALID_REMINDER_TARGETS, true)) {
			return 'non_responders';
		}
		return $target;
	}

	/**
	 * Set the reminder target.
	 *
	 * @param string $target One of 'non_responders', 'maybe', 'both'
	 */
	public function setReminderTarget(string $target): void {
		if (!in_array($target, self::VALID_REMINDER_TARGETS, true)) {
			$target = 'non_responders';
		}
		$this->appConfig->setValueString(self::APP_ID, 'reminder_target', $target);
	}

	/**
	 * Get all reminder settings at once.
	 *
	 * @return array{enabled: bool, reminderDays: int, reminderFrequency: int, reminderTarget: string}
	 */
	public function getReminderSettings(): array {
		return [
			'enabled' => $this->areRemindersEnabled(),
			'reminderDays' => $this->getReminderDays(),
			'reminderFrequency' => $this->getReminderFrequency(),
			'reminderTarget' => $this->getReminderTarget(),
		];
	}

	/**
	 * Set all reminder settings at once.
	 *
	 * @param array{enabled?: bool, reminderDays?: int, reminderFrequency?: int, reminderTarget?: string} $settings
	 */
	public function setReminderSettings(array $settings): void {
		if (isset($settings['enabled'])) {
			$this->setRemindersEnabled($settings['enabled']);
		}
		if (isset($settings['reminderDays'])) {
			$this->setReminderDays($settings['reminderDays']);
		}
		if (isset($settings['reminderFrequency'])) {
			$this->setReminderFrequency($settings['reminderFrequency']);
		}
		if (isset($settings['reminderTarget'])) {
			$this->setReminderTarget($settings['reminderTarget']);
		}
	}

	/**
	 * Check if calendar sync is enabled.
	 * When enabled, changes to linked calendar events will automatically
	 * update the corresponding attendance appointments.
	 *
	 * @return bool True if calendar sync is enabled
	 */
	public function isCalendarSyncEnabled(): bool {
		return $this->appConfig->getValueString(self::APP_ID, 'calendar_sync_enabled', 'no') === 'yes';
	}

	/**
	 * Set calendar sync enabled status.
	 *
	 * @param bool $enabled Whether calendar sync should be enabled
	 */
	public function setCalendarSyncEnabled(bool $enabled): void {
		$this->appConfig->setValueString(self::APP_ID, 'calendar_sync_enabled', $enabled ? 'yes' : 'no');
	}

	/**
	 * Check if the organization calendar feature is enabled.
	 * When enabled, appointments are automatically written as events into a
	 * configured shared calendar so the whole organization can see them.
	 *
	 * @return bool True if the organization calendar feature is enabled
	 */
	public function isOrgCalendarEnabled(): bool {
		return $this->appConfig->getValueString(self::APP_ID, 'org_calendar_enabled', 'no') === 'yes';
	}

	/**
	 * Set the organization calendar feature enabled status.
	 *
	 * @param bool $enabled Whether the organization calendar feature should be enabled
	 */
	public function setOrgCalendarEnabled(bool $enabled): void {
		$this->appConfig->setValueString(self::APP_ID, 'org_calendar_enabled', $enabled ? 'yes' : 'no');
	}

	/**
	 * Get the URI of the target organization calendar (as visible to the
	 * configured user, see getOrgCalendarUserId()).
	 *
	 * @return string Calendar URI, empty string if not configured
	 */
	public function getOrgCalendarUri(): string {
		return $this->appConfig->getValueString(self::APP_ID, 'org_calendar_uri', '');
	}

	/**
	 * Set the URI of the target organization calendar.
	 *
	 * @param string $uri Calendar URI
	 */
	public function setOrgCalendarUri(string $uri): void {
		$this->appConfig->setValueString(self::APP_ID, 'org_calendar_uri', $uri);
	}

	/**
	 * Get the user ID whose principal is used to resolve and write into the
	 * organization calendar (the admin who selected it).
	 *
	 * @return string User ID, empty string if not configured
	 */
	public function getOrgCalendarUserId(): string {
		return $this->appConfig->getValueString(self::APP_ID, 'org_calendar_user_id', '');
	}

	/**
	 * Set the user ID whose principal is used for organization calendar writes.
	 *
	 * @param string $userId User ID
	 */
	public function setOrgCalendarUserId(string $userId): void {
		$this->appConfig->setValueString(self::APP_ID, 'org_calendar_user_id', $userId);
	}

	/**
	 * Whether the response summary is carried in the organization calendar
	 * event's description.
	 *
	 * Every write to a calendar object raises the DAV activity "X updated event
	 * Y in calendar Z" for the owner and everybody the calendar is shared with —
	 * unconditionally, without comparing content. Carrying the summary therefore
	 * costs one such activity per answer. Nextcloud's own counter-setting is per
	 * activity type, not per calendar, so switching it off there silences every
	 * calendar the person has. This switch is the narrow one.
	 *
	 * Defaults to on, so an install that already carries the summary keeps it.
	 */
	public function isOrgCalendarSummaryEnabled(): bool {
		return $this->appConfig->getValueBool(self::APP_ID, 'org_calendar_summary', true);
	}

	/**
	 * Set whether the response summary is carried in the calendar event.
	 *
	 * @param bool $enabled Whether the summary should be carried
	 */
	public function setOrgCalendarSummaryEnabled(bool $enabled): void {
		$this->appConfig->setValueBool(self::APP_ID, 'org_calendar_summary', $enabled);
	}

	/**
	 * Whether vacation periods are written into a shared calendar, so everybody
	 * the calendar is shared with sees who is away.
	 */
	public function isVacationCalendarEnabled(): bool {
		return $this->appConfig->getValueBool(self::APP_ID, 'vacation_calendar_enabled', false);
	}

	public function setVacationCalendarEnabled(bool $enabled): void {
		$this->appConfig->setValueBool(self::APP_ID, 'vacation_calendar_enabled', $enabled);
	}

	/**
	 * URI of the vacation calendar, as visible to getVacationCalendarUserId().
	 */
	public function getVacationCalendarUri(): string {
		return $this->appConfig->getValueString(self::APP_ID, 'vacation_calendar_uri', '');
	}

	public function setVacationCalendarUri(string $uri): void {
		$this->appConfig->setValueString(self::APP_ID, 'vacation_calendar_uri', $uri);
	}

	/**
	 * The account whose principal resolves and writes the vacation calendar
	 * (the admin who selected it).
	 */
	public function getVacationCalendarUserId(): string {
		return $this->appConfig->getValueString(self::APP_ID, 'vacation_calendar_user_id', '');
	}

	public function setVacationCalendarUserId(string $userId): void {
		$this->appConfig->setValueString(self::APP_ID, 'vacation_calendar_user_id', $userId);
	}

	/**
	 * Check if push notifications are enabled.
	 *
	 * @return bool True if push notifications are enabled
	 */
	public function isPushEnabled(): bool {
		return $this->appConfig->getValueString(self::APP_ID, 'push_enabled', 'yes') === 'yes';
	}

	/**
	 * Set push notifications enabled status.
	 *
	 * @param bool $enabled Whether push notifications should be enabled
	 */
	public function setPushEnabled(bool $enabled): void {
		$this->appConfig->setValueString(self::APP_ID, 'push_enabled', $enabled ? 'yes' : 'no');
	}

	/**
	 * Check if the booking / planning feature is enabled instance-wide. When
	 * off, no booking UI is shown anywhere (the bookingEnabled capability is
	 * false). Defaults to off so plain yes/no users never see it.
	 *
	 * @return bool True if booking is enabled
	 */
	public function isBookingEnabled(): bool {
		return $this->appConfig->getValueString(self::APP_ID, 'booking_enabled', 'no') === 'yes';
	}

	/**
	 * Set the booking / planning feature enabled status.
	 *
	 * @param bool $enabled Whether booking should be enabled
	 */
	public function setBookingEnabled(bool $enabled): void {
		$this->appConfig->setValueString(self::APP_ID, 'booking_enabled', $enabled ? 'yes' : 'no');
	}

	/**
	 * Whether the public website feed answers. Off by default: it is the one
	 * place the app hands out appointments without a login.
	 */
	public function isPublicEventsEnabled(): bool {
		return $this->appConfig->getValueBool(self::APP_ID, 'public_events_enabled', false);
	}

	public function setPublicEventsEnabled(bool $enabled): void {
		$this->appConfig->setValueBool(self::APP_ID, 'public_events_enabled', $enabled);
	}

	/**
	 * Whether appointments offer "Maybe" as an answer. A per-appointment
	 * override wins; this is what an appointment without one follows.
	 *
	 * @return bool True if "Maybe" is offered
	 */
	public function isMaybeAllowed(): bool {
		return $this->appConfig->getValueBool(self::APP_ID, 'allow_maybe', true);
	}

	/**
	 * Set whether "Maybe" is offered where an appointment has no override.
	 *
	 * @param bool $allowed Whether "Maybe" should be offered
	 */
	public function setMaybeAllowed(bool $allowed): void {
		$this->appConfig->setValueBool(self::APP_ID, 'allow_maybe', $allowed);
	}

	/**
	 * Whether members have to give a reason (a comment) when they answer
	 * "No" or "Maybe". Off by default.
	 */
	public function isCommentRequiredForDecline(): bool {
		return $this->appConfig->getValueBool(self::APP_ID, 'comment_required_for_decline', false);
	}

	public function setCommentRequiredForDecline(bool $required): void {
		$this->appConfig->setValueBool(self::APP_ID, 'comment_required_for_decline', $required);
	}

	/**
	 * Minutes before an appointment starts that self-check-in opens.
	 * The window always closes at the appointment end.
	 */
	public function getSelfCheckinWindowMinutes(): int {
		$value = (int)$this->appConfig->getValueString(self::APP_ID, 'self_checkin_window_minutes', '30');
		return max(0, min(1440, $value));
	}

	public function setSelfCheckinWindowMinutes(int $minutes): void {
		// No clamp here — the getter clamps, which also covers values set via occ.
		$this->appConfig->setValueString(self::APP_ID, 'self_checkin_window_minutes', (string)$minutes);
	}

	/**
	 * Get the push proxy server URL.
	 * Configurable via occ: occ config:app:set attendance push_proxy_server --value="https://your-proxy.example.com"
	 *
	 * @return string The push proxy server URL
	 */
	public function getPushProxyServer(): string {
		return $this->appConfig->getValueString(self::APP_ID, 'push_proxy_server', self::DEFAULT_PUSH_PROXY_SERVER);
	}

	/**
	 * Set the push proxy server URL.
	 *
	 * @param string $url The push proxy server URL
	 */
	public function setPushProxyServer(string $url): void {
		$this->appConfig->setValueString(self::APP_ID, 'push_proxy_server', $url);
	}

	/**
	 * Check if the mobile app promotion banner is enabled.
	 *
	 * @return bool True if the banner should be shown to users
	 */
	public function isMobileAppBannerEnabled(): bool {
		return $this->appConfig->getValueString(self::APP_ID, 'mobile_app_banner_enabled', 'yes') === 'yes';
	}

	/**
	 * Set the mobile app promotion banner enabled status.
	 *
	 * @param bool $enabled Whether the banner should be shown to users
	 */
	public function setMobileAppBannerEnabled(bool $enabled): void {
		$this->appConfig->setValueString(self::APP_ID, 'mobile_app_banner_enabled', $enabled ? 'yes' : 'no');
	}

	/**
	 * Whether an admin collapsed the reminder-settings hint that Nextcloud
	 * keeps notifications out of people's inboxes — a deliberate choice on
	 * some instances, so the hint must not nag.
	 */
	public function isNotificationEmailHintDismissed(): bool {
		return $this->appConfig->getValueBool(self::APP_ID, 'notification_email_hint_dismissed', false);
	}

	public function setNotificationEmailHintDismissed(bool $dismissed): void {
		$this->appConfig->setValueBool(self::APP_ID, 'notification_email_hint_dismissed', $dismissed);
	}

	/**
	 * Whether an admin has walked the setup wizard to its end. Only decides
	 * which empty-instance hint admins get — the wizard stays reachable from
	 * the admin settings either way.
	 */
	public function isOnboardingCompleted(): bool {
		return $this->appConfig->getValueBool(self::APP_ID, 'onboarding_completed');
	}

	public function setOnboardingCompleted(bool $completed): void {
		$this->appConfig->setValueBool(self::APP_ID, 'onboarding_completed', $completed);
	}

	/**
	 * Get the display order for appointments.
	 *
	 * @return string 'name_first' or 'date_first'
	 */
	public function getDisplayOrder(): string {
		return $this->appConfig->getValueString(self::APP_ID, 'display_order', 'name_first');
	}

	/**
	 * Set the display order for appointments.
	 *
	 * @param string $order 'name_first' or 'date_first'
	 */
	public function setDisplayOrder(string $order): void {
		if (!in_array($order, ['name_first', 'date_first'], true)) {
			$order = 'name_first';
		}
		$this->appConfig->setValueString(self::APP_ID, 'display_order', $order);
	}

	public const AUDIT_LOG_VISIBILITY_MANAGERS = 'managers';
	public const AUDIT_LOG_VISIBILITY_ALL_WITH_OVERVIEW = 'all_with_response_overview';
	public const VALID_AUDIT_LOG_VISIBILITIES = [
		self::AUDIT_LOG_VISIBILITY_MANAGERS,
		self::AUDIT_LOG_VISIBILITY_ALL_WITH_OVERVIEW,
	];

	/**
	 * Master kill switch for the audit log + response-change notifications.
	 * When disabled, no events are recorded and no pushes fire.
	 */
	public function isAuditLogEnabled(): bool {
		return $this->appConfig->getValueString(self::APP_ID, 'audit_log_enabled', 'yes') === 'yes';
	}

	public function setAuditLogEnabled(bool $enabled): void {
		$this->appConfig->setValueString(self::APP_ID, 'audit_log_enabled', $enabled ? 'yes' : 'no');
	}

	/**
	 * Visibility scope for the audit-log read endpoint. 'managers' restricts
	 * to manage_appointments users; 'all_with_response_overview' opens it up
	 * to anyone who can already see the response summary.
	 */
	public function getAuditLogVisibility(): string {
		$value = $this->appConfig->getValueString(self::APP_ID, 'audit_log_visibility', self::AUDIT_LOG_VISIBILITY_MANAGERS);
		if (!in_array($value, self::VALID_AUDIT_LOG_VISIBILITIES, true)) {
			return self::AUDIT_LOG_VISIBILITY_MANAGERS;
		}
		return $value;
	}

	public function setAuditLogVisibility(string $visibility): void {
		if (!in_array($visibility, self::VALID_AUDIT_LOG_VISIBILITIES, true)) {
			$visibility = self::AUDIT_LOG_VISIBILITY_MANAGERS;
		}
		$this->appConfig->setValueString(self::APP_ID, 'audit_log_visibility', $visibility);
	}

	/**
	 * Reaches beyond this app: hides the email address of accounts in the
	 * server's own contact menus and account search.
	 */
	public function isAccountEmailHidden(): bool {
		return $this->appConfig->getValueBool(self::APP_ID, 'hide_account_email', false);
	}

	public function setAccountEmailHidden(bool $hidden): void {
		$this->appConfig->setValueBool(self::APP_ID, 'hide_account_email', $hidden);
	}

	// --- User-level settings ---

	private const ALLOWED_ICAL_TRIGGERS = ['PT15M', 'PT30M', 'PT1H', 'PT2H', 'P1D', 'P2D'];

	/**
	 * Get the user's iCal reminder trigger durations.
	 *
	 * @param string $userId The user ID
	 * @return list<string> List of duration strings (e.g. ['P1D', 'PT1H'])
	 */
	public function getUserIcalReminderTriggers(string $userId): array {
		$json = $this->userConfig->getValueString($userId, self::APP_ID, 'ical_reminder_triggers', '["PT1H"]');
		$values = json_decode($json, true);
		if (!is_array($values)) {
			return ['PT1H'];
		}
		return array_values(array_filter(
			$values,
			fn (mixed $v): bool => is_string($v) && in_array($v, self::ALLOWED_ICAL_TRIGGERS, true),
		));
	}

	/**
	 * Set the user's iCal reminder trigger durations.
	 *
	 * @param string $userId The user ID
	 * @param list<string> $values List of duration strings (e.g. ['P1D', 'PT1H'])
	 */
	public function setUserIcalReminderTriggers(string $userId, array $values): void {
		$filtered = array_values(array_unique(array_filter($values, function (string $v): bool {
			return in_array($v, self::ALLOWED_ICAL_TRIGGERS, true);
		})));
		$this->userConfig->setValueString($userId, self::APP_ID, 'ical_reminder_triggers', json_encode($filtered, JSON_THROW_ON_ERROR));
	}

	/**
	 * Per-user opt-in for response-change push notifications. Default is off
	 * so users only receive these notifications after explicitly enabling them.
	 */
	public function wantsResponseChangeNotifications(string $userId): bool {
		return $this->userConfig->getValueString($userId, self::APP_ID, 'notify_response_changes', 'no') === 'yes';
	}

	public function setWantsResponseChangeNotifications(string $userId, bool $enabled): void {
		$this->userConfig->setValueString($userId, self::APP_ID, 'notify_response_changes', $enabled ? 'yes' : 'no');
	}

	/**
	 * Whether the web UI already asked this user to rate the app.
	 */
	public function wasAskedForRating(string $userId): bool {
		return $this->userConfig->getValueBool($userId, self::APP_ID, 'rating_prompt_shown');
	}

	public function setAskedForRating(string $userId): void {
		$this->userConfig->setValueBool($userId, self::APP_ID, 'rating_prompt_shown', true);
	}
}
