<?php

declare(strict_types=1);

namespace OCA\Attendance;

/**
 * @psalm-type AttendanceAppointmentData = array{
 *   id: int,
 *   name: string,
 *   description: string,
 *   startDatetime: string,
 *   endDatetime: string,
 *   createdBy: string,
 *   createdAt: string,
 *   updatedAt: string,
 *   isActive: int,
 *   visibleUsers: list<string>,
 *   visibleGroups: list<string>,
 *   visibleTeams: list<string>,
 *   organizers: list<string>,
 *   calendarUri: ?string,
 *   calendarEventUid: ?string,
 *   seriesId: ?string,
 *   seriesPosition: ?int,
 *   sendNotification: bool,
 *   closedAt: ?string,
 *   cancelledAt: ?string,
 *   cancelReason: ?string,
 *   responseDeadline: ?string,
 *   location: ?string,
 *   categoryId: ?int,
 *   createTalkRoom: bool,
 *   talkRoomToken: ?string,
 *   allowMaybe: bool,
 *   maxAttendees: ?int,
 *   waitlistEnabled: bool,
 *   isAllDay: bool,
 *   isPublic: bool,
 *   publicDescription: ?string,
 *   occupancy: int,
 *   isFull: bool,
 * }
 * @psalm-type AttendanceMyPermissions = array{
 *   isOrganizer: bool,
 *   isAttendee: bool,
 *   canEdit: bool,
 *   canSeeResponses: bool,
 *   canSeeResponseCounts: bool,
 *   canSeeComments: bool,
 *   canSeeAuditLog: bool,
 * }
 * @psalm-type AttendanceResponseData = array{
 *   id: int,
 *   appointmentId: int,
 *   userId: string,
 *   response: string,
 *   comment: string,
 *   respondedAt: ?string,
 *   checkinState: string,
 *   checkinComment: string,
 *   checkinBy: string,
 *   checkinAt: ?string,
 *   isCheckedIn: bool,
 *   responseSource: ?string,
 *   checkinSource: ?string,
 *   bookingStatus: ?string,
 *   waitlisted: bool,
 *   waitlistPosition: ?int,
 * }
 * @psalm-type AttendanceResponseWithUser = array{
 *   id: int,
 *   appointmentId: int,
 *   userId: string,
 *   response: string,
 *   comment: string,
 *   respondedAt: ?string,
 *   checkinState: string,
 *   checkinComment: string,
 *   checkinBy: string,
 *   checkinAt: ?string,
 *   isCheckedIn: bool,
 *   responseSource: ?string,
 *   checkinSource: ?string,
 *   bookingStatus: ?string,
 *   userName: string,
 *   userGroups: list<string>,
 *   isGuest?: bool,
 *   waitlisted?: bool,
 * }
 * @psalm-type AttendanceGuestsAppStatus = array{
 *   enabled: bool,
 *   whitelistEnabled: bool,
 *   attendanceInWhitelist: bool,
 * }
 * @psalm-type AttendanceNotificationsAppStatus = array{
 *   emailForwardingEnabled: bool,
 *   emailHintDismissed: bool,
 * }
 * @psalm-type AttendanceGuestCreationResult = array{
 *   userId: string,
 *   displayName: string,
 *   email: string,
 *   isGuest: bool,
 *   alreadyExisted: bool,
 * }
 * @psalm-type AttendanceAppointmentWithResponse = array{
 *   id: int,
 *   name: string,
 *   description: string,
 *   startDatetime: string,
 *   endDatetime: string,
 *   createdBy: string,
 *   createdAt: string,
 *   updatedAt: string,
 *   isActive: int,
 *   visibleUsers: list<string>,
 *   visibleGroups: list<string>,
 *   visibleTeams: list<string>,
 *   organizers: list<array{id: string, label: string, type: string}>,
 *   calendarUri: ?string,
 *   calendarEventUid: ?string,
 *   seriesId: ?string,
 *   seriesPosition: ?int,
 *   sendNotification: bool,
 *   closedAt: ?string,
 *   cancelledAt: ?string,
 *   cancelReason: ?string,
 *   responseDeadline: ?string,
 *   location: ?string,
 *   categoryId: ?int,
 *   isAllDay: bool,
 *   userResponse: AttendanceResponseData|null,
 *   responseSummary?: array<string, mixed>,
 *   attachments: list<array<string, mixed>>,
 *   myPermissions: AttendanceMyPermissions,
 *   isPast?: bool,
 * }
 * @psalm-type AttendanceAppointmentPage = array{
 *   appointments: list<AttendanceAppointmentWithResponse>,
 *   total: int,
 *   unansweredCount: ?int,
 *   facets: array{locations: list<string>, categoryIds: list<int>, roles: list<string>},
 * }
 * @psalm-type AttendanceNavigationAppointment = array{
 *   id: int,
 *   name: string,
 *   startDatetime: string,
 *   isAllDay: bool,
 *   userResponse: ?array{response: string},
 *   closedAt: ?string,
 *   cancelledAt: ?string,
 *   inAudience: bool,
 * }
 * @psalm-type AttendanceCheckinData = array{
 *   appointment: AttendanceAppointmentData,
 *   users: list<array<string, mixed>>,
 *   userGroups: list<string>,
 * }
 * @psalm-type AttendanceBulkAppointmentItem = array{
 *   name: string,
 *   description: string,
 *   startDatetime: string,
 *   endDatetime: string,
 *   visibleUsers?: list<string>,
 *   visibleGroups?: list<string>,
 *   visibleTeams?: list<string>,
 *   calendarUri?: string,
 *   calendarEventUid?: string,
 *   responseDeadline?: string,
 *   location?: string,
 *   categoryId?: int,
 *   allowMaybe?: bool,
 *   maxAttendees?: int,
 *   waitlistEnabled?: bool,
 *   isAllDay?: bool,
 *   isPublic?: bool,
 *   publicDescription?: string,
 * }
 * @psalm-type AttendanceAudienceRef = array{id: string, label: string, type: string, isGuest?: bool}
 * @psalm-type AttendanceDirectoryEntry = array{id: string, label: string, type: string, icon: string, isGuest: bool}
 * @psalm-type AttendanceOwnProfile = array{
 *   userId: string,
 *   displayName: string,
 *   biography: string,
 *   canChangeDisplayName: bool,
 *   canChangeAvatar: bool,
 * }
 * @psalm-type AttendanceUserProfile = array{
 *   userId: string,
 *   displayName: string,
 *   biography: ?string,
 * }
 * @psalm-type AttendanceProfileDirectory = array{
 *   profiles: list<AttendanceUserProfile>,
 *   complete: bool,
 * }
 * @psalm-type AttendanceCategoryTemplate = array{
 *   name: string,
 *   description: string,
 *   location: string,
 *   responseDeadlineValue: ?int,
 *   responseDeadlineUnit: ?string,
 *   maxAttendees: ?int,
 *   waitlistEnabled: ?bool,
 *   allowMaybe: ?bool,
 *   sendNotification: ?bool,
 *   isPublic: ?bool,
 *   visibleUsers: list<AttendanceAudienceRef>,
 *   visibleGroups: list<AttendanceAudienceRef>,
 *   visibleTeams: list<AttendanceAudienceRef>,
 * }
 * @psalm-type AttendanceCategoryTemplateInput = array{
 *   name?: string,
 *   description?: string,
 *   location?: string,
 *   responseDeadlineValue?: ?int,
 *   responseDeadlineUnit?: ?string,
 *   maxAttendees?: ?int,
 *   waitlistEnabled?: ?bool,
 *   allowMaybe?: ?bool,
 *   sendNotification?: ?bool,
 *   isPublic?: ?bool,
 *   visibleUsers?: list<string>,
 *   visibleGroups?: list<string>,
 *   visibleTeams?: list<string>,
 * }
 * @psalm-type AttendanceCategoryData = array{
 *   id: int,
 *   name: string,
 *   icon: string,
 *   template: ?AttendanceCategoryTemplate,
 * }
 * @psalm-type AttendanceVacationData = array{
 *   id: int,
 *   userId: string,
 *   startDate: string,
 *   endDate: string,
 *   note: ?string,
 *   createdAt: string,
 *   updatedAt: string,
 * }
 * @psalm-type AttendanceVacationEntry = array{
 *   userId: string,
 *   displayName: string,
 *   startDate: string,
 *   endDate: string,
 *   note: ?string,
 * }
 * @psalm-type AttendanceVacationConflicts = array{
 *   count: int,
 *   users: list<AttendanceVacationEntry>,
 * }
 * @psalm-type AttendanceGroupOption = array{id: string, displayName: string}
 * @psalm-type AttendanceTeamOption = array{id: string, label: string, type: string}
 * @psalm-type AttendancePermissionSetting = array{mode: string, groups: list<string>, categories?: list<int>}
 * @psalm-type AttendancePermissionSettings = array<string, AttendancePermissionSetting>
 * @psalm-type AttendanceUserPermissions = array{
 *   canManageAppointments: bool,
 *   canCreateAppointments: bool,
 *   canCheckin: bool,
 *   canSeeResponseOverview: bool,
 *   canSeeResponseCounts: bool,
 *   canSeeComments: bool,
 *   canSelfCheckin: bool,
 *   canRespondForOthers: bool,
 *   canSeeStatistics: bool,
 *   canSeeIndividualResponses: bool,
 *   canSeeAllAppointments: bool,
 *   canSeeTeamVacations: bool,
 *   canExport: bool,
 *   canPublishAppointments: bool,
 * }
 * @psalm-type AttendanceIcalFeed = array{
 *   feedUrl: string,
 *   createdAt: ?string,
 *   lastUsedAt: ?string,
 *   organizerAvailable: bool,
 * }
 * @psalm-type AttendanceCapabilities = array{
 *   calendarAvailable: bool,
 *   calendarSyncEnabled: bool,
 *   teamsAvailable: bool,
 *   calendarSyncAvailable: bool,
 *   notificationsAppEnabled: bool,
 *   closing: bool,
 *   cancelling: bool,
 *   bookingEnabled: bool,
 *   scheduledFilter: bool,
 *   remindMaybe: bool,
 *   responseOptions: bool,
 *   allowMaybeDefault: bool,
 *   commentRequiredForDecline: bool,
 *   attendanceLimit: bool,
 *   responseToggle: bool,
 *   guestInvitation: bool,
 *   auditLog: bool,
 *   selfCheckin: bool,
 *   organizers: bool,
 *   respondOnBehalf: bool,
 *   responseCounts: bool,
 *   locationsAvailable: bool,
 *   categoriesAvailable: bool,
 *   categoryTemplates: bool,
 *   statisticsAvailable: bool,
 *   talkRoomsAvailable: bool,
 *   talkRoomDeletion: bool,
 *   seeAllAppointments: bool,
 *   vacationManagementEnabled: bool,
 *   roleFilter: bool,
 *   pagination: bool,
 *   allDay: bool,
 *   userProfiles: bool,
 *   organizerCalendar: bool,
 *   cancellationReason: bool,
 *   publicEvents: bool,
 * }
 * @psalm-type AttendanceAuditUserRef = array{
 *   userId: string,
 *   displayName: string,
 * }
 * @psalm-type AttendanceAuditEvent = array{
 *   id: int,
 *   appointmentId: int,
 *   verb: string,
 *   actorId: ?string,
 *   subjectId: ?string,
 *   meta: array<string, mixed>,
 *   source: ?string,
 *   createdAt: ?string,
 *   actor: ?AttendanceAuditUserRef,
 *   subject: ?AttendanceAuditUserRef,
 * }
 * @psalm-type AttendanceAuditPage = array{
 *   items: list<AttendanceAuditEvent>,
 *   total: int,
 *   hasMore: bool,
 * }
 * @psalm-type AttendanceOnboardingState = array{
 *   setupPrompt: bool,
 *   firstAppointmentPrompt: bool,
 * }
 * @psalm-type AttendanceUserConfig = array{
 *   displayOrder: string,
 *   mobileAppBannerEnabled: bool,
 *   hasPushDevice: bool,
 *   onboarding: AttendanceOnboardingState,
 *   ratingPromptDue?: bool,
 * }
 * @psalm-type AttendanceAdminReminderConfig = array{
 *   enabled: bool,
 *   reminderDays: int,
 *   reminderFrequency: int,
 *   reminderTarget: string,
 * }
 * @psalm-type AttendanceAdminCalendarSyncConfig = array{
 *   enabled: bool,
 * }
 * @psalm-type AttendanceAdminOrgCalendarConfig = array{
 *   enabled: bool,
 *   calendarUri: ?string,
 *   userId: ?string,
 *   summary: bool,
 * }
 * @psalm-type AttendanceAdminVacationCalendarConfig = array{
 *   enabled: bool,
 *   calendarUri: ?string,
 *   userId: ?string,
 * }
 * @psalm-type AttendanceWritableCalendar = array{
 *   uri: string,
 *   displayName: string,
 *   color: string,
 * }
 * @psalm-type AttendanceAdminAuditConfig = array{
 *   enabled: bool,
 *   visibility: string,
 * }
 * @psalm-type AttendanceAdminPublicEventsConfig = array{
 *   enabled: bool,
 *   urls: AttendancePublicEventsUrls,
 * }
 * @psalm-type AttendanceAdminConfig = array{
 *   whitelistedGroups: list<string>,
 *   whitelistedTeams: list<AttendanceTeamOption>,
 *   responseSummaryGroupsMode: string,
 *   responseSummaryTeamsMode: string,
 *   permissions: AttendancePermissionSettings,
 *   reminders: AttendanceAdminReminderConfig,
 *   calendarSync: AttendanceAdminCalendarSyncConfig,
 *   orgCalendar: AttendanceAdminOrgCalendarConfig,
 *   vacationCalendar: AttendanceAdminVacationCalendarConfig,
 *   audit: AttendanceAdminAuditConfig,
 *   displayOrder: string,
 *   pushEnabled: bool,
 *   mobileAppBannerEnabled: bool,
 *   bookingEnabled: bool,
 *   publicEvents: AttendanceAdminPublicEventsConfig,
 *   allowMaybe: bool,
 *   commentRequiredForDecline: bool,
 *   selfCheckinWindowMinutes: int,
 *   hideAccountEmail: bool,
 *   guestsApp: AttendanceGuestsAppStatus,
 *   notificationsApp: AttendanceNotificationsAppStatus,
 * }
 * @psalm-type AttendanceAdminStatus = array{
 *   nextAppointment: ?array{name: string, startDatetime: string, isAllDay: bool},
 *   nextReminderRun: ?string,
 *   pushDeviceCount: int,
 * }
 * @psalm-type AttendanceSelfCheckinAppointment = array{
 *   id: int,
 *   name: string,
 *   description: string,
 *   startDatetime: string,
 *   endDatetime: string,
 *   createdBy: string,
 *   createdAt: string,
 *   updatedAt: string,
 *   isActive: int,
 *   visibleUsers: list<string>,
 *   visibleGroups: list<string>,
 *   visibleTeams: list<string>,
 *   calendarUri: ?string,
 *   calendarEventUid: ?string,
 *   seriesId: ?string,
 *   seriesPosition: ?int,
 *   sendNotification: bool,
 *   closedAt: ?string,
 *   cancelledAt: ?string,
 *   responseDeadline: ?string,
 *   location: ?string,
 *   categoryId: ?int,
 *   alreadyCheckedIn: bool,
 *   checkinState: ?string,
 *   checkinAt: ?string,
 * }
 * @psalm-type AttendanceSelfCheckinNextUpcoming = array{
 *   id: int,
 *   name: string,
 *   startDatetime: string,
 *   isAllDay: bool,
 *   checkinWindowStartsAt: string,
 * }
 * @psalm-type AttendanceSelfCheckinOverview = array{
 *   appointments: list<AttendanceSelfCheckinAppointment>,
 *   nextUpcoming: ?AttendanceSelfCheckinNextUpcoming,
 * }
 * @psalm-type AttendanceSelfCheckinResult = array{
 *   appointment: AttendanceAppointmentData,
 *   checkinState: string,
 *   checkinAt: ?string,
 *   alreadyCheckedIn: bool,
 * }
 * @psalm-type AttendancePushConfig = array{
 *   enabled: bool,
 *   proxyServer: string,
 * }
 * @psalm-type AttendanceDeleteResult = array{
 *   deletedCount: int,
 * }
 * @psalm-type AttendanceExportResult = array{
 *   path: string,
 *   filename: string,
 * }
 * @psalm-type AttendanceExportSeries = array{
 *   seriesId: string,
 *   name: string,
 *   startDatetime: string,
 *   endDatetime: string,
 *   appointmentCount: int,
 *   isAllDay: bool,
 *   ongoing: bool,
 * }
 * @psalm-type AttendanceReminderResult = array{
 *   sent: int,
 * }
 * @psalm-type AttendanceLicenseInfo = array{
 *   status: 'trial'|'active'|'expired'|'none',
 *   tier: ?string,
 *   memberLimit: ?int,
 *   deviceCount: int,
 *   trialEndsAt: ?string,
 *   expiresAt: ?string,
 *   groupTrialAvailable: bool,
 *   groupTrialDevices: int,
 *   trialExtensionAvailable: bool,
 *   purchaseInterestAt: ?string,
 * }
 * @psalm-type AttendanceLicenseStatus = array{
 *   state: 'ok'|'no_devices'|'unreachable'|'unavailable',
 *   license: ?AttendanceLicenseInfo,
 *   checkedAt: ?string,
 * }
 * @psalm-type AttendanceTestReminderResult = array{
 *   sent: int,
 *   appointmentName: string,
 * }
 * @psalm-type AttendanceStatisticsPerson = array{
 *   userId: string,
 *   displayName: string,
 *   isGuest: bool,
 *   sections: list<string>,
 *   targetCount: int,
 *   yes: int,
 *   no: int,
 *   maybe: int,
 *   noResponse: int,
 *   present: int,
 *   absent: int,
 *   notRecorded: int,
 *   attendanceBase: int,
 *   noShow: int,
 *   scheduled: int,
 *   notScheduled: int,
 *   schedulingBase: int,
 *   responseRate: ?float,
 *   acceptRate: ?float,
 *   attendanceRate: ?float,
 *   absenceRate: ?float,
 *   scheduledRate: ?float,
 * }
 * @psalm-type AttendanceStatisticsTotals = array{
 *   targetCount: int,
 *   yes: int,
 *   no: int,
 *   maybe: int,
 *   noResponse: int,
 *   present: int,
 *   absent: int,
 *   notRecorded: int,
 *   attendanceBase: int,
 *   noShow: int,
 *   scheduled: int,
 *   notScheduled: int,
 *   schedulingBase: int,
 *   responseRate: ?float,
 *   acceptRate: ?float,
 *   attendanceRate: ?float,
 *   absenceRate: ?float,
 *   scheduledRate: ?float,
 * }
 * @psalm-type AttendanceStatisticsSection = array{
 *   id: string,
 *   displayName: string,
 *   personCount: int,
 *   targetCount: int,
 *   yes: int,
 *   no: int,
 *   maybe: int,
 *   noResponse: int,
 *   present: int,
 *   absent: int,
 *   notRecorded: int,
 *   attendanceBase: int,
 *   noShow: int,
 *   scheduled: int,
 *   notScheduled: int,
 *   schedulingBase: int,
 *   responseRate: ?float,
 *   acceptRate: ?float,
 *   attendanceRate: ?float,
 *   absenceRate: ?float,
 *   scheduledRate: ?float,
 * }
 * @psalm-type AttendanceStatisticsTimelinePoint = array{
 *   appointmentId: int,
 *   name: string,
 *   startDatetime: ?string,
 *   targetCount: int,
 *   yes: int,
 *   present: int,
 *   attendanceRecorded: bool,
 * }
 * @psalm-type AttendanceStatisticsCategory = array{
 *   categoryId: ?int,
 *   displayName: string,
 *   appointmentCount: int,
 *   targetCount: int,
 *   yes: int,
 *   present: int,
 *   attendanceBase: int,
 *   acceptRate: ?float,
 *   attendanceRate: ?float,
 * }
 * @psalm-type AttendanceStatistics = array{
 *   appointmentCount: int,
 *   pastCount: int,
 *   attendanceRecordedCount: int,
 *   groupBy: string,
 *   schedulingEnabled: bool,
 *   people: list<AttendanceStatisticsPerson>,
 *   sections: list<AttendanceStatisticsSection>,
 *   totals: AttendanceStatisticsTotals,
 *   timeline: list<AttendanceStatisticsTimelinePoint>,
 *   byCategory: list<AttendanceStatisticsCategory>,
 * }
 * @psalm-type AttendanceStatisticsPersonEntry = array{
 *   appointmentId: int,
 *   name: string,
 *   startDatetime: ?string,
 *   response: ?string,
 *   checkinState: ?string,
 *   attendanceRecorded: bool,
 *   comment: ?string,
 * }
 * @psalm-type AttendanceStatisticsPersonDetail = array{
 *   userId: string,
 *   displayName: string,
 *   isGuest: bool,
 *   entries: list<AttendanceStatisticsPersonEntry>,
 * }
 * @psalm-type AttendancePublicEvent = array{
 *   id: int,
 *   title: string,
 *   start: string,
 *   end: string,
 *   allDay: bool,
 *   timeZone: string,
 *   location: ?string,
 *   category: ?string,
 *   description: ?string,
 *   cancelled: bool,
 * }
 * @psalm-type AttendancePublicEvents = array{
 *   events: list<AttendancePublicEvent>,
 *   labels: array{cancelled: string, allDay: string, empty: string},
 * }
 * @psalm-type AttendancePublicEventsUrls = array{
 *   json: string,
 *   ics: string,
 *   script: string,
 * }
 */
class ResponseDefinitions {
}
