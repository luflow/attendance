<?php

return [
	'routes' => [
		// Vue pages
		['name' => 'page#index', 'url' => '/', 'verb' => 'GET'],
		['name' => 'page#unanswered', 'url' => '/unanswered', 'verb' => 'GET'],
		['name' => 'page#past', 'url' => '/past', 'verb' => 'GET'],
		['name' => 'page#all', 'url' => '/all', 'verb' => 'GET'],
		['name' => 'page#appointment', 'url' => '/appointment/{id}', 'verb' => 'GET'],
		// Legacy shape produced by <=1.42, redirects to the canonical URL.
		['name' => 'page#legacyAllAppointment', 'url' => '/all/appointment/{id}', 'verb' => 'GET'],
		['name' => 'page#statistics', 'url' => '/statistics', 'verb' => 'GET'],
		['name' => 'page#checkin', 'url' => '/checkin/{id}', 'verb' => 'GET'],
		['name' => 'page#create', 'url' => '/create', 'verb' => 'GET'],
		['name' => 'page#edit', 'url' => '/edit/{id}', 'verb' => 'GET'],
		['name' => 'page#copy', 'url' => '/copy/{id}', 'verb' => 'GET'],

		// Appointment management routes
		// NOTE: Specific routes must come BEFORE wildcard {id} routes
		['name' => 'appointment#index', 'url' => '/api/appointments', 'verb' => 'GET'],
		['name' => 'appointment#bulkCreate', 'url' => '/api/appointments/bulk', 'verb' => 'POST'],
		['name' => 'appointment#navigation', 'url' => '/api/appointments/navigation', 'verb' => 'GET'],
		['name' => 'appointment#widget', 'url' => '/api/appointments/widget', 'verb' => 'GET'],
		['name' => 'appointment#locationSuggestions', 'url' => '/api/appointments/locations', 'verb' => 'GET'],
		['name' => 'appointment#show', 'url' => '/api/appointments/{id}', 'verb' => 'GET'],
		['name' => 'appointment#create', 'url' => '/api/appointments', 'verb' => 'POST'],
		['name' => 'appointment#update', 'url' => '/api/appointments/{id}', 'verb' => 'PUT'],
		['name' => 'appointment#destroy', 'url' => '/api/appointments/{id}', 'verb' => 'DELETE'],

		// Attendance response routes
		['name' => 'appointment#respond', 'url' => '/api/appointments/{id}/respond', 'verb' => 'POST'],
		['name' => 'appointment#respondForUser', 'url' => '/api/appointments/{appointmentId}/respond/{targetUserId}', 'verb' => 'POST'],
		['name' => 'appointment#getResponses', 'url' => '/api/appointments/{id}/responses', 'verb' => 'GET'],

		// Audit log
		['name' => 'audit#index', 'url' => '/api/appointments/{id}/audit', 'verb' => 'GET'],

		// Check-in functionality routes
		['name' => 'appointment#checkinResponse', 'url' => '/api/appointments/{appointmentId}/checkin/{targetUserId}', 'verb' => 'POST'],
		['name' => 'appointment#getCheckinData', 'url' => '/api/appointments/{id}/checkin-data', 'verb' => 'GET'],
		['name' => 'appointment#resetCheckin', 'url' => '/api/appointments/{id}/checkin-reset', 'verb' => 'DELETE'],

		// Reminder endpoints
		['name' => 'appointment#sendReminders', 'url' => '/api/appointments/{id}/remind', 'verb' => 'POST'],
		['name' => 'appointment#sendReminderToUser', 'url' => '/api/appointments/{id}/remind/{userId}', 'verb' => 'POST'],

		// Close / re-open inquiry
		['name' => 'appointment#close', 'url' => '/api/appointments/{id}/close', 'verb' => 'POST'],
		['name' => 'appointment#reopen', 'url' => '/api/appointments/{id}/reopen', 'verb' => 'POST'],
		['name' => 'appointment#createTalkRoom', 'url' => '/api/appointments/{id}/talk-room', 'verb' => 'POST'],
		['name' => 'appointment#deleteTalkRoom', 'url' => '/api/appointments/{id}/talk-room', 'verb' => 'DELETE'],
		['name' => 'appointment#cancel', 'url' => '/api/appointments/{id}/cancel', 'verb' => 'POST'],
		['name' => 'appointment#uncancel', 'url' => '/api/appointments/{id}/uncancel', 'verb' => 'POST'],
		['name' => 'appointment#book', 'url' => '/api/appointments/{id}/book/{userId}', 'verb' => 'POST'],
		['name' => 'appointment#unbook', 'url' => '/api/appointments/{id}/unbook/{userId}', 'verb' => 'POST'],

		// Admin settings
		['name' => 'admin#getSettings', 'url' => '/api/admin/settings', 'verb' => 'GET'],
		['name' => 'admin#saveSettings', 'url' => '/api/admin/settings', 'verb' => 'POST'],
		['name' => 'admin#sendTestReminder', 'url' => '/api/admin/test-reminder', 'verb' => 'POST'],
		['name' => 'admin#syncOrgCalendar', 'url' => '/api/admin/org-calendar/sync', 'verb' => 'POST'],
		['name' => 'admin#syncVacationCalendar', 'url' => '/api/admin/vacation-calendar/sync', 'verb' => 'POST'],

		// Mobile-app license; the relay fetches the proof to confirm this server's URL
		['name' => 'license#status', 'url' => '/api/admin/license', 'verb' => 'GET'],
		['name' => 'license#proof', 'url' => '/api/license/proof', 'verb' => 'GET'],

		// Categories (admin-managed list; GET is available to any user for the
		// appointment-form picker and the list filter)
		['name' => 'category#index', 'url' => '/api/categories', 'verb' => 'GET'],
		['name' => 'category#create', 'url' => '/api/admin/categories', 'verb' => 'POST'],
		['name' => 'category#update', 'url' => '/api/admin/categories/{id}', 'verb' => 'PUT'],
		['name' => 'category#destroy', 'url' => '/api/admin/categories/{id}', 'verb' => 'DELETE'],

		// Vacation management
		// NOTE: Specific routes must come BEFORE wildcard {id} routes
		['name' => 'vacation#index', 'url' => '/api/vacations', 'verb' => 'GET'],
		['name' => 'vacation#overview', 'url' => '/api/vacations/team', 'verb' => 'GET'],
		['name' => 'vacation#conflicts', 'url' => '/api/vacations/conflicts', 'verb' => 'GET'],
		['name' => 'vacation#create', 'url' => '/api/vacations', 'verb' => 'POST'],
		['name' => 'vacation#applyToAppointments', 'url' => '/api/vacations/{id}/apply-responses', 'verb' => 'POST'],
		['name' => 'vacation#update', 'url' => '/api/vacations/{id}', 'verb' => 'PUT'],
		['name' => 'vacation#destroy', 'url' => '/api/vacations/{id}', 'verb' => 'DELETE'],

		// User data
		['name' => 'appointment#getPermissions', 'url' => '/api/user/permissions', 'verb' => 'GET'],
		['name' => 'appointment#getUserConfig', 'url' => '/api/user/config', 'verb' => 'GET'],
		['name' => 'appointment#markRatingPromptShown', 'url' => '/api/user/rating-prompt', 'verb' => 'POST'],
		['name' => 'appointment#getUserSettings', 'url' => '/api/user/settings', 'verb' => 'GET'],
		['name' => 'appointment#saveUserSettings', 'url' => '/api/user/settings', 'verb' => 'POST'],

		// Capabilities
		['name' => 'appointment#getCapabilities', 'url' => '/api/capabilities', 'verb' => 'GET'],

		// Push notifications
		['name' => 'appointment#getPushConfig', 'url' => '/api/push-config', 'verb' => 'GET'],

		// Search
		['name' => 'appointment#searchUsersGroupsTeams', 'url' => '/api/search/users-groups-teams', 'verb' => 'GET'],

		// Profiles (Nextcloud's own name, avatar and biography)
		['name' => 'profile#show', 'url' => '/api/profile', 'verb' => 'GET'],
		['name' => 'profile#update', 'url' => '/api/profile', 'verb' => 'PUT'],
		['name' => 'profile#updateAvatar', 'url' => '/api/profile/avatar', 'verb' => 'POST'],
		['name' => 'profile#index', 'url' => '/api/profiles', 'verb' => 'GET'],

		// Guest accounts (via the Nextcloud Guests app)
		['name' => 'appointment#createGuest', 'url' => '/api/guests', 'verb' => 'POST'],

		// Export
		['name' => 'appointment#export', 'url' => '/api/export', 'verb' => 'POST'],
		['name' => 'appointment#exportSeries', 'url' => '/api/export/series', 'verb' => 'GET'],

		// Statistics
		// NOTE: Specific routes must come BEFORE wildcard {targetUserId} routes
		['name' => 'statistics#index', 'url' => '/api/statistics', 'verb' => 'GET'],
		['name' => 'statistics#export', 'url' => '/api/statistics/export', 'verb' => 'POST'],
		['name' => 'statistics#person', 'url' => '/api/statistics/person/{targetUserId}', 'verb' => 'GET'],

		// iCal feed
		['name' => 'ical#getToken', 'url' => '/api/ical/token', 'verb' => 'GET'],
		['name' => 'ical#regenerateToken', 'url' => '/api/ical/token/regenerate', 'verb' => 'POST'],
		['name' => 'ical#feed', 'url' => '/ical/{token}.ics', 'verb' => 'GET'],

		// Public website feed: the appointments organizers released, no login
		['name' => 'public_events#index', 'url' => '/public/events.json', 'verb' => 'GET'],
		['name' => 'public_events#ics', 'url' => '/public/events.ics', 'verb' => 'GET'],

		// Calendar integration (for importing events)
		['name' => 'calendar#isAvailable', 'url' => '/api/calendar/available', 'verb' => 'GET'],
		['name' => 'calendar#getCalendars', 'url' => '/api/calendar/calendars', 'verb' => 'GET'],
		['name' => 'calendar#getEvents', 'url' => '/api/calendar/events', 'verb' => 'GET'],

		// Quick response (public endpoints for email/notification links)
		['name' => 'quick_response#showConfirmation', 'url' => '/respond/{appointmentId}', 'verb' => 'GET'],
		['name' => 'quick_response#confirmResponse', 'url' => '/respond/{appointmentId}/confirm', 'verb' => 'POST'],

		// Self check-in (NFC / deep link)
		['name' => 'self_checkin#getActiveAppointments', 'url' => '/api/self-checkin/appointments', 'verb' => 'GET'],
		['name' => 'self_checkin#checkin', 'url' => '/api/self-checkin', 'verb' => 'POST'],
		['name' => 'self_checkin#showPage', 'url' => '/self-checkin', 'verb' => 'GET'],
	]
];
