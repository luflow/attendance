<template>
	<div class="appointment-form-view" data-test="appointment-form-view">
		<div class="form-header">
			<div class="header-actions">
				<BackButton @click="goBack" />
				<NcButton
					v-if="mode === 'create' && props.calendarAvailable"
					variant="tertiary"
					data-test="button-import-calendar"
					@click="showCalendarPicker = true">
					<template #icon>
						<CalendarImport :size="20" />
					</template>
					{{ t("attendance", "Import from calendar") }}
				</NcButton>
			</div>
			<h2 class="page-heading" data-test="form-title">
				{{ pageTitle }}
			</h2>
		</div>

		<LoadingState v-if="loading || bulkImporting"
			:text="bulkImporting
				? t('attendance', 'Importing appointments\u00A0…')
				: t('attendance', 'Loading\u00A0…')" />

		<form
			v-else
			class="appointment-form"
			data-test="appointment-form"
			@submit.prevent="handleSubmit">
			<!-- Calendar Link Info (shown when linked to calendar, not for copy mode) -->
			<div
				v-if="hasCalendarReference && mode !== 'copy'"
				class="form-section">
				<div class="calendar-link-header">
					<LinkVariant :size="20" />
					<h3>{{ t("attendance", "Linked to calendar") }}</h3>
					<a
						:href="calendarSyncSettingsUrl"
						target="_blank"
						class="auto-sync-chip-link">
						<NcChip
							v-if="props.calendarSyncEnabled"
							variant="success"
							:text="t('attendance', 'Auto-sync enabled')"
							noClose>
							<template #icon>
								<CalendarSync :size="16" />
							</template>
						</NcChip>
					</a>
				</div>
				<p class="hint-text">
					{{
						t(
							"attendance",
							"This appointment is linked to a calendar event.",
						)
					}}
					<template v-if="props.calendarSyncEnabled">
						{{
							t(
								"attendance",
								"Changes to the calendar event will automatically overwrite title, description, and date/time of this appointment.",
							)
						}}
					</template>
					<template v-else>
						{{
							t(
								"attendance",
								"Changes to the calendar event will not be synced.",
							)
						}}
						<a :href="calendarSyncSettingsUrl" target="_blank">{{
							t("attendance", "Enable auto-sync")
						}}</a>
					</template>
				</p>
			</div>

			<!-- Series Info (shown when appointment is part of a series) -->
			<div
				v-if="seriesId && mode === 'edit'"
				class="form-section">
				<div class="series-info-header">
					<RepeatIcon :size="20" />
					<h3>{{ t("attendance", "Part of a recurring series") }}</h3>
				</div>
				<p class="hint-text">
					{{
						t(
							"attendance",
							"This appointment is part of a series. When saving, you can choose to apply changes to this appointment only, this and future appointments, or all appointments in the series.",
						)
					}}
				</p>
			</div>

			<div class="form-section">
				<div v-if="categoriesAvailable" class="form-field">
					<label for="appointment-category">{{ t('attendance', 'Category') }}</label>
					<NcSelect
						id="appointment-category"
						:modelValue="formData.categoryId"
						:options="categories"
						:reduce="(category) => category.id"
						label="name"
						:multiple="false"
						:clearable="true"
						:placeholder="t('attendance', 'Select a category …')"
						data-test="input-appointment-category"
						@update:modelValue="onCategoryChange">
						<template #no-options>
							{{ categories.length === 0
								? t('attendance', 'No categories yet — create some in the admin settings.')
								: t('attendance', 'No matching categories') }}
						</template>
						<template #option="option">
							<span class="category-option">
								<component :is="categoryIconComponent(option.icon)" :size="16" />
								<span>{{ option.name }}</span>
							</span>
						</template>
						<template #selected-option="option">
							<span class="category-option">
								<component :is="categoryIconComponent(option.icon)" :size="16" />
								<span>{{ option.name }}</span>
							</span>
						</template>
					</NcSelect>
					<NcButton
						v-if="templateDiffers"
						class="apply-template"
						variant="tertiary"
						data-test="button-apply-template"
						@click="applyTemplate">
						<template #icon>
							<TextBoxCheckOutline :size="20" />
						</template>
						<!-- TRANSLATORS: Button under the category field of the appointment form. A category can carry a template — a description and an access restriction — and this button writes it into the form, replacing what is there. -->
						{{ t('attendance', 'Apply template') }}
					</NcButton>
				</div>

				<NcTextField
					v-model="formData.name"
					:label="t('attendance', 'Appointment name')"
					data-test="input-appointment-name" />

				<MarkdownEditor
					v-model="formData.description"
					:label="t('attendance', 'Description')"
					:placeholder="
						t('attendance', 'Write your description here\u00A0…')
					"
					data-test="input-appointment-description"
					minHeight="150px" />

				<div v-if="locationsAvailable" class="form-field">
					<!-- TRANSLATORS: The venue an appointment takes place at — not a file or storage path. Free text, so it can be a room, a street address or just a city. Also written to the LOCATION field of calendar events. -->
					<label for="appointment-location">{{ t('attendance', 'Location') }}</label>
					<NcSelect
						id="appointment-location"
						v-model="formData.location"
						:options="locationSuggestions"
						:taggable="true"
						:multiple="false"
						:clearable="true"
						:placeholder="t('attendance', 'Search or add a location\u00A0…')"
						data-test="input-appointment-location" />
				</div>
			</div>

			<div class="form-section">
				<h3>{{ t("attendance", "Date & time") }}</h3>
				<NcCheckboxRadioSwitch
					:modelValue="formData.isAllDay"
					data-test="checkbox-all-day"
					@update:modelValue="onAllDayChange">
					<!-- TRANSLATORS: Checkbox in the appointment form, same as in the Calendar app: the appointment takes whole days and has no time of day (German "Ganztägig"). -->
					{{ t("attendance", "All day") }}
				</NcCheckboxRadioSwitch>
				<div class="datetime-fields">
					<NcDateTimePickerNative
						id="start-datetime"
						:modelValue="startDateObject"
						v-bind="pickerAttrs"
						:label="formData.isAllDay ? t('attendance', 'Start date') : t('attendance', 'Start date & time')"
						data-test="input-start-datetime"
						@update:modelValue="onStartDatetimeChange"
						@blur="onStartDatetimeBlur" />

					<NcDateTimePickerNative
						id="end-datetime"
						:modelValue="endPickerValue"
						v-bind="pickerAttrs"
						:label="formData.isAllDay ? t('attendance', 'End date') : t('attendance', 'End date & time')"
						data-test="input-end-datetime"
						@update:modelValue="onEndDatetimeChange" />
				</div>

				<RecurrenceSelector
					v-if="mode === 'create'"
					:startDate="startDateObject"
					:duration="appointmentDuration"
					:allDay="formData.isAllDay"
					:disabled="saving"
					data-test="recurrence-selector"
					@update:occurrences="onRecurrenceUpdate"
					@update:validationWarning="onRecurrenceWarningUpdate" />
			</div>

			<div class="form-section">
				<h3>{{ t("attendance", "Attachments") }}</h3>
				<p class="hint-text">
					{{
						t(
							"attendance",
							"Files that are important for this appointment can be selected here.",
						)
					}}
				</p>
				<div
					v-if="attachments.length > 0"
					class="attachment-list"
					data-test="attachment-list">
					<NcChip
						v-for="attachment in attachments"
						:key="attachment.fileId"
						:text="attachment.fileName"
						:data-test="`attachment-chip-${attachment.fileId}`"
						@close="removeAttachment(attachment.fileId)">
						<template #icon>
							<Paperclip :size="16" />
						</template>
					</NcChip>
				</div>
				<NcButton
					variant="secondary"
					type="button"
					data-test="button-add-attachment"
					@click.stop.prevent="openFilePicker">
					<template #icon>
						<Plus :size="20" />
					</template>
					<!-- TRANSLATORS: Button opening the Nextcloud file picker to attach files. "Files" is the name of the Nextcloud Files app (German "Dateien"), not files in general. -->
					{{ t("attendance", "Add from Files") }}
				</NcButton>
			</div>

			<div class="form-section">
				<h3>{{ t("attendance", "Response deadline") }}</h3>
				<p class="hint-text">
					{{
						t(
							"attendance",
							"After this date, the inquiry is automatically closed and no further responses are accepted. Reminders are scheduled relative to the deadline.",
						)
					}}
				</p>
				<div class="deadline-mode-row" data-test="deadline-mode-row">
					<NcCheckboxRadioSwitch
						v-model="deadlineMode"
						value="none"
						name="deadline-mode"
						type="radio"
						data-test="deadline-mode-none">
						{{ t("attendance", "No deadline") }}
					</NcCheckboxRadioSwitch>
					<NcCheckboxRadioSwitch
						v-model="deadlineMode"
						value="relative"
						name="deadline-mode"
						type="radio"
						data-test="deadline-mode-relative">
						{{ t("attendance", "Relative to start") }}
					</NcCheckboxRadioSwitch>
					<NcCheckboxRadioSwitch
						v-model="deadlineMode"
						value="absolute"
						name="deadline-mode"
						type="radio"
						data-test="deadline-mode-absolute">
						{{ t("attendance", "Specific date and time") }}
					</NcCheckboxRadioSwitch>
				</div>
				<div
					v-if="deadlineMode === 'relative'"
					class="deadline-relative-row"
					data-test="deadline-relative-row">
					<NcTextField
						v-model="deadlineRelativeValueStr"
						type="number"
						min="1"
						class="deadline-relative-value"
						:label="deadlineNumberLabel"
						data-test="input-deadline-relative-value" />
					<select
						v-model="deadlineRelativeUnit"
						class="deadline-relative-unit"
						data-test="select-deadline-relative-unit"
						:aria-label="t('attendance', 'Unit')">
						<option
							v-for="opt in deadlineUnitOptions"
							:key="opt.value"
							:value="opt.value">
							{{ opt.label }}
						</option>
					</select>
					<span class="deadline-relative-suffix">{{
						t("attendance", "before each appointment starts")
					}}</span>
				</div>
				<div
					v-if="deadlineMode === 'absolute'"
					class="deadline-field"
					data-test="deadline-absolute-row">
					<NcDateTimePickerNative
						id="response-deadline"
						:modelValue="deadlineAbsoluteDateObject"
						type="datetime-local"
						step="900"
						:label="t('attendance', 'Response deadline')"
						data-test="input-response-deadline"
						@update:modelValue="onDeadlineAbsoluteChange" />
				</div>
				<NcCheckboxRadioSwitch
					v-if="deadlineMode === 'absolute' && isRecurring"
					v-model="deadlineAbsoluteLiteral"
					type="switch"
					data-test="deadline-absolute-literal">
					{{
						t(
							"attendance",
							"Apply this exact deadline to every appointment",
						)
					}}
				</NcCheckboxRadioSwitch>
				<p
					v-if="deadlineWarning"
					class="hint-text deadline-warning"
					data-test="deadline-warning">
					{{ deadlineWarning }}
				</p>
			</div>

			<div v-if="attendanceLimitAvailable" class="form-section">
				<h3>{{ t("attendance", "Attendance limit & waitlist") }}</h3>
				<!-- TRANSLATORS: Hint under the attendance-limit field in the appointment form. It explains what setting a number does — once that many people have said yes, the rest can only queue — and that leaving it empty keeps the appointment open to everyone. -->
				<p class="hint-text">
					{{
						t(
							"attendance",
							"Once that many people have said yes the appointment is full. Leave empty for no limit.",
						)
					}}
				</p>
				<div class="form-field">
					<NcTextField
						:modelValue="maxAttendeesInput"
						type="number"
						min="0"
						:label="t('attendance', 'Maximum attendees')"
						:placeholder="t('attendance', 'Unlimited')"
						data-test="input-max-attendees"
						@update:modelValue="(value) => (maxAttendeesInput = value)" />
				</div>
				<NcCheckboxRadioSwitch
					v-if="hasAttendanceLimit"
					v-model="waitlistEnabled"
					data-test="checkbox-waitlist-enabled">
					{{ t("attendance", "Offer a waitlist when full") }}
				</NcCheckboxRadioSwitch>
			</div>

			<div v-if="responseOptionsAvailable && !hasAttendanceLimit" class="form-section">
				<h3>{{ t("attendance", "Answer options") }}</h3>
				<!-- TRANSLATORS: Hint under the "Maybe" switch in the appointment form. It explains what turning the option off does — people are left with a straight yes or no — and is aimed at organizers who find "Maybe" unhelpful for this particular appointment. -->
				<p class="hint-text">
					{{
						t(
							"attendance",
							"Without “Maybe” people are left with a clear yes or no.",
						)
					}}
				</p>
				<NcCheckboxRadioSwitch
					v-model="allowMaybe"
					data-test="checkbox-allow-maybe">
					{{ t("attendance", "Offer “Maybe” as an answer") }}
				</NcCheckboxRadioSwitch>
			</div>

			<div
				v-if="notificationsAppEnabled && (mode === 'create' || mode === 'copy')"
				class="form-section">
				<h3>{{ t("attendance", "Notification") }}</h3>
				<!-- TRANSLATORS: Hint under the notification toggle when creating an appointment. It tells the organizer what the people on the other end actually get: a notification on their devices that pushes for a quick answer. The last sentence is guidance on when to use it, so that the urgent wording of that notification stays true — routine appointments are better left unnotified. -->
				<p class="hint-text">
					{{
						t(
							"attendance",
							"Notifies everyone who can see this appointment and asks them to answer right away. Use it when you need responses quickly.",
						)
					}}
				</p>
				<NcCheckboxRadioSwitch
					v-model="sendNotification"
					data-test="checkbox-send-notification">
					{{ t("attendance", "Send notification") }}
				</NcCheckboxRadioSwitch>
			</div>

			<div v-if="talkRoomsAvailable" class="form-section">
				<h3>{{ t("attendance", "Talk room") }}</h3>
				<p class="hint-text">
					{{ talkRoomHint }}
				</p>
				<NcCheckboxRadioSwitch
					v-model="createTalkRoom"
					data-test="checkbox-create-talk-room">
					{{ talkRoomToggleLabel }}
				</NcCheckboxRadioSwitch>
			</div>

			<div v-if="publishingAvailable" class="form-section">
				<h3>{{ t("attendance", "Website") }}</h3>
				<!-- TRANSLATORS: Hint under the switch that lists an appointment on the organization's public website. "Description" refers to the appointment's normal description field above. -->
				<p class="hint-text">
					{{
						t(
							"attendance",
							"Lists name, time, location and category on your public website. Responses and the description stay internal.",
						)
					}}
				</p>
				<NcCheckboxRadioSwitch
					v-model="isPublic"
					data-test="checkbox-is-public">
					{{ t("attendance", "Show on the website") }}
				</NcCheckboxRadioSwitch>
				<NcTextArea
					v-if="isPublic"
					v-model="publicDescription"
					:label="t('attendance', 'Text for the website (optional)')"
					:placeholder="t('attendance', 'For example: Free entry, donations welcome\u00A0…')"
					resize="vertical"
					data-test="input-public-description" />
			</div>

			<div class="form-section">
				<h3>{{ t("attendance", "Restrict access") }}</h3>
				<p class="hint-text">
					{{
						t(
							"attendance",
							"Limits who can see this appointment. Leave empty for all users.",
						)
					}}
				</p>
				<AudienceSelect
					v-model="visibilityItems"
					:guestInvitation="guestInvitationAvailable"
					data-test="select-visibility" />
				<p v-if="guestInvitationAvailable" class="guest-invite-hint">
					<AccountPlus :size="14" />
					{{ t('attendance', 'Enter an email address to invite a guest without a Nextcloud account.') }}
				</p>
				<NcNoteCard
					v-if="hasTrackingMismatch"
					type="warning"
					class="visibility-warning">
					{{
						t(
							"attendance",
							'Some users may appear in the section "Others" in the response summary because they are not configured for tracking.',
						)
					}}
					<a :href="adminSettingsUrl" target="_blank">{{
						t("attendance", "Configure in administration settings")
					}}</a>
				</NcNoteCard>
			</div>

			<div v-if="organizersAvailable" class="form-section">
				<h3>{{ t("attendance", "Organizers") }}</h3>
				<p class="hint-text">
					{{
						t(
							"attendance",
							"Organizers can edit this appointment and see all responses. Organizers can add other organizers but only remove themselves.",
						)
					}}
				</p>
				<NcSelect
					v-model="organizerItems"
					:options="organizerSearchResults"
					:loading="isSearchingOrganizers"
					:multiple="true"
					keepOpen
					:filterable="false"
					label="label"
					:placeholder="t('attendance', 'Search users\u00A0…')"
					data-test="select-organizers"
					@search="onOrganizerSearch">
					<template #option="{ label }">
						<span style="display: flex; align-items: center; gap: 8px">
							<Account :size="20" />
							<span>{{ label }}</span>
						</span>
					</template>
					<template #selected-option="{ label }">
						<span style="display: flex; align-items: center; gap: 8px">
							<Account :size="16" />
							<span>{{ label }}</span>
						</span>
					</template>
				</NcSelect>
			</div>
		</form>

		<div v-if="!loading && !bulkImporting" class="form-actions" data-test="form-actions">
			<div class="form-actions__content">
				<span v-if="isDirty" class="form-actions__hint" data-test="unsaved-hint">
					{{ t("attendance", "Unsaved changes") }}
				</span>
				<NcButton
					variant="secondary"
					data-test="button-cancel"
					@click="goBack">
					{{ t("attendance", "Cancel") }}
				</NcButton>
				<NcButton
					variant="primary"
					:disabled="saving"
					data-test="button-save"
					@click="handleSubmit">
					<template v-if="saving" #icon>
						<NcLoadingIcon :size="20" />
					</template>
					{{ saveButtonLabel }}
				</NcButton>
			</div>
		</div>

		<!-- Calendar Event Picker Modal -->
		<CalendarEventPicker
			:show="showCalendarPicker"
			@close="showCalendarPicker = false"
			@select="handleCalendarEventSelect"
			@bulkSelect="handleBulkImport" />

		<!-- Series Action Dialog (for edit mode) -->
		<SeriesActionDialog
			:show="showSeriesDialog"
			action="edit"
			:seriesCount="seriesCount"
			@confirm="handleSeriesEditConfirm"
			@cancel="showSeriesDialog = false" />
	</div>
</template>

<script setup>
import axios from '@nextcloud/axios'
import {
	getFilePickerBuilder,
	showError,
	showSuccess,
} from '@nextcloud/dialogs'
import { subscribe as subscribeToEvent, unsubscribe as unsubscribeFromEvent } from '@nextcloud/event-bus'
import { generateUrl } from '@nextcloud/router'
import {
	NcButton,
	NcCheckboxRadioSwitch,
	NcChip,
	NcDateTimePickerNative,
	NcLoadingIcon,
	NcNoteCard,
	NcSelect,
	NcTextArea,
	NcTextField,
} from '@nextcloud/vue'
import { addDays, startOfDay } from 'date-fns'
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import Account from 'vue-material-design-icons/Account.vue'
import AccountPlus from 'vue-material-design-icons/AccountPlus.vue'
import CalendarImport from 'vue-material-design-icons/CalendarImport.vue'
import CalendarSync from 'vue-material-design-icons/CalendarSync.vue'
import LinkVariant from 'vue-material-design-icons/LinkVariant.vue'
import Paperclip from 'vue-material-design-icons/Paperclip.vue'
import Plus from 'vue-material-design-icons/Plus.vue'
import RepeatIcon from 'vue-material-design-icons/Repeat.vue'
import TextBoxCheckOutline from 'vue-material-design-icons/TextBoxCheckOutline.vue'
import RecurrenceSelector from '../components/appointment/RecurrenceSelector.vue'
import SeriesActionDialog from '../components/appointment/SeriesActionDialog.vue'
import CalendarEventPicker from '../components/calendar/CalendarEventPicker.vue'
import AudienceSelect from '../components/common/AudienceSelect.vue'
import BackButton from '../components/common/BackButton.vue'
import LoadingState from '../components/common/LoadingState.vue'
import MarkdownEditor from '../components/common/MarkdownEditor.vue'
import { useCategories } from '../composables/useCategories.js'
import { usePermissions } from '../composables/usePermissions.js'
import { useUnsavedChanges } from '../composables/useUnsavedChanges.js'
import { searchDirectory, toAudienceIds, toAudienceItem, toAudienceItems } from '../utils/audience.js'
import { categoryIconComponent } from '../utils/categoryIcons.js'
import { allDaySpan } from '../utils/datetime.js'

const props = defineProps({
	mode: {
		type: String,
		required: true,
		validator: (value) => ['create', 'edit', 'copy'].includes(value),
	},
	appointmentId: {
		type: Number,
		default: null,
	},
	notificationsAppEnabled: {
		type: Boolean,
		default: false,
	},
	calendarAvailable: {
		type: Boolean,
		default: false,
	},
	calendarSyncEnabled: {
		type: Boolean,
		default: false,
	},
})

const emit = defineEmits(['saved', 'cancelled'])

// Start with loading=true for edit/copy modes to prevent form flicker
const loading = ref(props.mode === 'edit' || props.mode === 'copy')
const saving = ref(false)

const formData = reactive({
	name: '',
	description: '',
	location: '',
	categoryId: null,
	startDatetime: '',
	endDatetime: '',
	// All day: start and end are local midnights, the end the one after the last day.
	isAllDay: false,
	visibleUsers: [],
	visibleGroups: [],
	visibleTeams: [],
	organizers: [],
})

// Deadline UI is split into three modes that the user toggles between:
//   'none'     → no deadline
//   'relative' → integer + unit, applied per-occurrence (start − offset)
//   'absolute' → a specific datetime; for series/recurring, an extra toggle
//                decides whether the picked datetime is used literally for
//                every occurrence or rebased per-occurrence.
const deadlineMode = ref('none')
const deadlineRelativeValueStr = ref('1')
const deadlineRelativeUnit = ref('days')
const deadlineAbsolute = ref('') // datetime-local string
const deadlineAbsoluteLiteral = ref(true)
const hadDeadlineInitially = ref(false)

const UNIT_MS = {
	minutes: 60 * 1000,
	hours: 60 * 60 * 1000,
	days: 24 * 60 * 60 * 1000,
	weeks: 7 * 24 * 60 * 60 * 1000,
}

// TRANSLATORS: Label of the number field of a response deadline, next to a unit dropdown (minutes, hours, days, weeks) — an amount as in "2 days", not a serial number.
const deadlineNumberLabel = t('attendance', 'Number')
const deadlineUnitOptions = computed(() => [
	{ value: 'minutes', label: t('attendance', 'minutes') },
	{ value: 'hours', label: t('attendance', 'hours') },
	{ value: 'days', label: t('attendance', 'days') },
	{ value: 'weeks', label: t('attendance', 'weeks') },
])

const deadlineRelativeValue = computed(() => {
	const n = Number(deadlineRelativeValueStr.value)
	return Number.isFinite(n) && n >= 0 ? Math.floor(n) : 0
})

const deadlineRelativeOffsetMs = computed(() => deadlineRelativeValue.value * UNIT_MS[deadlineRelativeUnit.value])

const { permissions, capabilities, loadPermissions } = usePermissions()

const visibilityItems = ref([])
const guestInvitationAvailable = computed(() => capabilities.guestInvitation === true)

const organizerItems = ref([])
const organizerSearchResults = ref([])
const isSearchingOrganizers = ref(false)
const organizersAvailable = computed(() => capabilities.organizers === true)

const locationsAvailable = computed(() => capabilities.locationsAvailable === true)
const talkRoomsAvailable = computed(() => capabilities.talkRoomsAvailable === true)
const responseOptionsAvailable = computed(() => capabilities.responseOptions === true)
const attendanceLimitAvailable = computed(() => capabilities.attendanceLimit === true)

// Who lands in the room depends on the planning feature, and so does when the
// room opens — promising "the scheduled people" on an instance without planning
// would simply be wrong.
// "when closing" only holds while planning is on — without it the room opens on
// the first acceptance, so the label must not promise the close.
const talkRoomToggleLabel = computed(() => {
	if (capabilities.bookingEnabled) {
		// TRANSLATORS: Label of the toggle that opens a Talk room, on instances where the planning feature is on — the room appears when the inquiry is closed.
		return t('attendance', 'Open a Talk room when closing')
	}
	// TRANSLATORS: Label of the toggle that opens a Talk room, on instances without the planning feature — the room appears as soon as somebody accepts, so no point in time is named.
	return t('attendance', 'Open a Talk room for this appointment')
})

const talkRoomHint = computed(() => {
	if (capabilities.bookingEnabled) {
		// TRANSLATORS: Hint under the Talk room toggle, on instances where the planning feature is on. The room opens when the inquiry is closed and holds the people who were given a place, so the organizers can settle the remaining details there — meeting points, car pools, who brings what.
		return t('attendance', 'Opens a Talk room with the scheduled people once the inquiry is closed, so the remaining details can be sorted out there.')
	}
	// TRANSLATORS: Hint under the Talk room toggle, on instances without the planning feature. There is no "scheduled" state, so everyone who accepted is in, and the room opens as soon as the first person does rather than waiting for the inquiry to close.
	return t('attendance', 'Opens a Talk room with everyone who accepted, as soon as the first person does, so the remaining details can be sorted out there.')
})
const locationSuggestions = ref([])
async function loadLocationSuggestions() {
	try {
		const response = await axios.get(generateUrl('/apps/attendance/api/appointments/locations'))
		locationSuggestions.value = response.data
	} catch {
		// Suggestions are a convenience; the field stays usable without them.
		locationSuggestions.value = []
	}
}

const categoriesAvailable = computed(() => capabilities.categoriesAvailable === true)
const { categories, loadCategories, getCategory } = useCategories()

// Calendar import only ever gives us a category by name (the source event's
// CATEGORIES text) — categories are admin-managed, so we resolve it against
// the known list rather than creating one on the fly. No match → unset.
function findCategoryIdByName(name) {
	if (!name) {
		return null
	}
	const match = categories.find((category) => category.name === name)
	return match ? match.id : null
}
// Organizer list as loaded in edit mode — updates omit the field when it is
// unchanged so the server skips re-validating every organizer on plain edits.
const initialOrganizerIds = ref(null)

const sendNotification = ref(false)
const createTalkRoom = ref(false)
const publishingAvailable = computed(() => capabilities.publicEvents === true && permissions.canPublishAppointments === true)
const isPublic = ref(false)
const publicDescription = ref('')
// A new appointment starts on whatever the instance offers; editing an existing
// one loads its own answer, and saving always writes one either way.
const allowMaybe = ref(capabilities.allowMaybeDefault !== false)
// Kept as the raw field text so an empty box stays empty rather than snapping
// to 0; the payload turns it into a number or null on save.
const maxAttendeesInput = ref('')
const waitlistEnabled = ref(true)
const attendanceLimit = computed(() => {
	const parsed = Number.parseInt(maxAttendeesInput.value, 10)
	return Number.isFinite(parsed) && parsed > 0 ? parsed : null
})
// A limit and "Maybe" cannot coexist — a maybe would hold a spot away from
// somebody who would commit — so the answer-options section steps aside, the
// same rule the server applies.
const hasAttendanceLimit = computed(() => attendanceLimit.value !== null)

// What the selected category's template puts into the form; empty where it
// covers nothing.
const categoryTemplate = computed(() => {
	const template = getCategory(formData.categoryId)?.template
	const hasDeadline = Boolean(template?.responseDeadlineValue && template?.responseDeadlineUnit)
	return {
		name: template?.name ?? '',
		description: template?.description ?? '',
		location: template?.location ?? '',
		deadline: hasDeadline ? { value: template.responseDeadlineValue, unit: template.responseDeadlineUnit } : null,
		maxAttendees: template?.maxAttendees ?? null,
		waitlistEnabled: template?.waitlistEnabled ?? null,
		allowMaybe: template?.allowMaybe ?? null,
		sendNotification: template?.sendNotification ?? null,
		isPublic: template?.isPublic ?? null,
		audience: toAudienceItems(template),
	}
})

const sorted = (list) => [...list].sort()

const audienceKey = (items) => JSON.stringify(sorted(items.map((item) => item.id)))
const sameAudience = (a, b) => audienceKey(a) === audienceKey(b)

const instanceAllowsMaybe = () => capabilities.allowMaybeDefault !== false
// Notification only exists on new appointments, and only with the app on.
const notificationOffered = computed(() => props.notificationsAppEnabled && (props.mode === 'create' || props.mode === 'copy'))

function currentDeadline() {
	return deadlineMode.value === 'relative'
		? { value: Number.parseInt(deadlineRelativeValueStr.value, 10), unit: deadlineRelativeUnit.value }
		: null
}
const sameDeadline = (a, b) => (a === null && b === null) || (a !== null && b !== null && a.value === b.value && a.unit === b.unit)

function setDeadline(deadline) {
	if (deadline === null) {
		deadlineMode.value = 'none'
		return
	}
	deadlineMode.value = 'relative'
	deadlineRelativeValueStr.value = String(deadline.value)
	deadlineRelativeUnit.value = deadline.unit
}

// A new appointment follows the category: a field that is still empty, or still
// the previous category's template value, takes the new one. Own input stays.
function onCategoryChange(categoryId) {
	const previous = categoryTemplate.value
	formData.categoryId = categoryId
	if (props.mode === 'edit') {
		return
	}
	const next = categoryTemplate.value
	const follows = (current, before, empty) => empty || current === before

	if (follows(formData.name, previous.name, !formData.name.trim())) {
		formData.name = next.name
	}
	if (!formData.description.trim() || formData.description === previous.description) {
		formData.description = next.description
	}
	if (locationsAvailable.value && follows(formData.location, previous.location, !formData.location.trim())) {
		formData.location = next.location
	}
	if (visibilityItems.value.length === 0 || sameAudience(visibilityItems.value, previous.audience)) {
		visibilityItems.value = next.audience
	}
	if (deadlineMode.value === 'none' || (deadlineMode.value === 'relative' && sameDeadline(currentDeadline(), previous.deadline))) {
		setDeadline(next.deadline)
	}
	if (attendanceLimitAvailable.value
		&& follows(maxAttendeesInput.value, previous.maxAttendees === null ? '' : String(previous.maxAttendees), maxAttendeesInput.value === '')) {
		maxAttendeesInput.value = next.maxAttendees === null ? '' : String(next.maxAttendees)
		waitlistEnabled.value = next.waitlistEnabled ?? true
	}
	if (responseOptionsAvailable.value && !hasAttendanceLimit.value
		&& follows(allowMaybe.value, previous.allowMaybe ?? instanceAllowsMaybe(), allowMaybe.value === instanceAllowsMaybe())) {
		allowMaybe.value = next.allowMaybe ?? instanceAllowsMaybe()
	}
	if (notificationOffered.value && follows(sendNotification.value, previous.sendNotification === true, !sendNotification.value)) {
		sendNotification.value = next.sendNotification === true
	}
	if (publishingAvailable.value && follows(isPublic.value, previous.isPublic === true, !isPublic.value)) {
		isPublic.value = next.isPublic === true
	}
}

// What "Apply template" would change: only fields the template sets and the form offers.
const templateDiffers = computed(() => {
	const t_ = categoryTemplate.value
	return (t_.name !== '' && formData.name !== t_.name)
		|| (t_.description !== '' && formData.description !== t_.description)
		|| (locationsAvailable.value && t_.location !== '' && formData.location !== t_.location)
		|| (t_.audience.length > 0 && !sameAudience(visibilityItems.value, t_.audience))
		|| (t_.deadline !== null && !sameDeadline(currentDeadline(), t_.deadline))
		|| (attendanceLimitAvailable.value && t_.maxAttendees !== null
			&& (attendanceLimit.value !== t_.maxAttendees || (t_.waitlistEnabled !== null && waitlistEnabled.value !== t_.waitlistEnabled)))
		|| (responseOptionsAvailable.value && !hasAttendanceLimit.value && t_.allowMaybe !== null && allowMaybe.value !== t_.allowMaybe)
		|| (notificationOffered.value && t_.sendNotification !== null && sendNotification.value !== t_.sendNotification)
		|| (publishingAvailable.value && t_.isPublic !== null && isPublic.value !== t_.isPublic)
})

function applyTemplate() {
	const t_ = categoryTemplate.value
	if (t_.name) {
		formData.name = t_.name
	}
	if (t_.description) {
		formData.description = t_.description
	}
	if (locationsAvailable.value && t_.location) {
		formData.location = t_.location
	}
	if (t_.audience.length > 0) {
		visibilityItems.value = t_.audience
	}
	if (t_.deadline !== null) {
		setDeadline(t_.deadline)
	}
	if (attendanceLimitAvailable.value && t_.maxAttendees !== null) {
		maxAttendeesInput.value = String(t_.maxAttendees)
		waitlistEnabled.value = t_.waitlistEnabled ?? true
	}
	if (responseOptionsAvailable.value && !hasAttendanceLimit.value && t_.allowMaybe !== null) {
		allowMaybe.value = t_.allowMaybe
	}
	if (notificationOffered.value && t_.sendNotification !== null) {
		sendNotification.value = t_.sendNotification
	}
	if (publishingAvailable.value && t_.isPublic !== null) {
		isPublic.value = t_.isPublic
	}
}
const trackingGroups = ref([])
const trackingTeams = ref([])
const attachments = ref([])
const showCalendarPicker = ref(false)
const calendarReference = ref({ calendarUri: null, calendarEventUid: null })
const recurrenceOccurrences = ref([])
const recurrenceWarning = ref(null)
const isRecurring = computed(() => recurrenceOccurrences.value.length > 1)
const seriesId = ref(null)
const seriesCount = ref(0)
const showSeriesDialog = ref(false)

const appointmentDuration = computed(() => {
	if (!formData.startDatetime || !formData.endDatetime) return 0
	const start = new Date(formData.startDatetime)
	const end = new Date(formData.endDatetime)
	if (isNaN(start.getTime()) || isNaN(end.getTime())) return 0
	return end.getTime() - start.getTime()
})

function onRecurrenceUpdate(occurrences) {
	recurrenceOccurrences.value = occurrences
}

function onRecurrenceWarningUpdate(warning) {
	recurrenceWarning.value = warning
}

const saveButtonLabel = computed(() => {
	if (isRecurring.value) {
		return n(
			'attendance',
			'Create {count} appointment',
			'Create {count} appointments',
			recurrenceOccurrences.value.length,
			{ count: recurrenceOccurrences.value.length },
		)
	}
	return t('attendance', 'Save')
})

const pageTitle = computed(() => {
	switch (props.mode) {
		case 'edit':
			return t('attendance', 'Edit appointment')
		case 'copy':
			return t('attendance', 'Copy appointment')
		default:
			return t('attendance', 'Create appointment')
	}
})

const hasTrackingMismatch = computed(() => {
	// No selections at all - no warning needed
	if (
		formData.visibleGroups.length === 0
		&& formData.visibleUsers.length === 0
		&& formData.visibleTeams.length === 0
	) {
		return false
	}
	// No tracking groups AND no tracking teams configured - no warning needed
	if (trackingGroups.value.length === 0 && trackingTeams.value.length === 0) {
		return false
	}
	// Individual users selected - they might appear under "Others"
	if (formData.visibleUsers.length > 0) {
		return true
	}
	// Check if any selected team is NOT in tracking teams
	if (formData.visibleTeams.length > 0) {
		const hasNonTrackingTeam = formData.visibleTeams.some((teamId) => !trackingTeams.value.includes(teamId))
		if (hasNonTrackingTeam) {
			return true
		}
	}
	// Check if any selected group is NOT in tracking groups
	if (formData.visibleGroups.length > 0) {
		const hasNonTrackingGroup = formData.visibleGroups.some((groupId) => !trackingGroups.value.includes(groupId))
		if (hasNonTrackingGroup) {
			return true
		}
	}
	return false
})

const adminSettingsUrl = computed(() => {
	return generateUrl('/settings/admin/attendance')
})

const calendarSyncSettingsUrl = computed(() => {
	return generateUrl('/settings/admin/attendance#calendar-sync')
})

const hasCalendarReference = computed(() => {
	return (
		calendarReference.value.calendarUri
		&& calendarReference.value.calendarEventUid
	)
})

// Convert string datetime to Date object for NcDateTimePickerNative
const startDateObject = computed(() => {
	if (!formData.startDatetime) return null
	const date = new Date(formData.startDatetime)
	return isNaN(date.getTime()) ? null : date
})

const endDateObject = computed(() => {
	if (!formData.endDatetime) return null
	const date = new Date(formData.endDatetime)
	return isNaN(date.getTime()) ? null : date
})

const pickerAttrs = computed(() => (formData.isAllDay
	? { type: 'date' }
	: { type: 'datetime-local', step: 900 }))

// All day, the end field names the last day rather than the midnight after it.
const endPickerValue = computed(() => (formData.isAllDay && endDateObject.value
	? addDays(endDateObject.value, -1)
	: endDateObject.value))

const deadlineAbsoluteDateObject = computed(() => {
	if (!deadlineAbsolute.value) return null
	const date = new Date(deadlineAbsolute.value)
	return isNaN(date.getTime()) ? null : date
})

/**
 * Resolve the deadline (as a Date) for a given occurrence start.
 * Returns null when no deadline applies.
 *
 * @param {string} occurrenceStartLocal Local-input datetime ("YYYY-MM-DDTHH:mm").
 * @return {Date|null}
 */
function resolveDeadlineFor(occurrenceStartLocal) {
	if (deadlineMode.value === 'none') return null
	if (deadlineMode.value === 'relative') {
		if (!occurrenceStartLocal) return null
		const start = new Date(occurrenceStartLocal)
		if (isNaN(start.getTime())) return null
		return new Date(start.getTime() - deadlineRelativeOffsetMs.value)
	}
	if (!deadlineAbsolute.value) return null
	const abs = new Date(deadlineAbsolute.value)
	if (isNaN(abs.getTime())) return null
	if (!isRecurring.value || deadlineAbsoluteLiteral.value) {
		return abs
	}
	// Recurring + non-literal: shift by the delta between this occurrence and
	// the reference start. Same offset semantics as the legacy implementation.
	if (!formData.startDatetime || !occurrenceStartLocal) return abs
	const refStart = new Date(formData.startDatetime).getTime()
	const occStart = new Date(occurrenceStartLocal).getTime()
	if (isNaN(refStart) || isNaN(occStart)) return abs
	return new Date(abs.getTime() + (occStart - refStart))
}

const deadlineWarning = computed(() => {
	if (deadlineMode.value === 'none') return null
	if (deadlineMode.value === 'relative' && deadlineRelativeValue.value < 1) {
		return t('attendance', 'Time before start must be at least 1 minute')
	}
	if (deadlineMode.value === 'absolute' && !deadlineAbsolute.value) {
		return null
	}
	const deadline = resolveDeadlineFor(formData.startDatetime)
	if (!deadline) return null
	const start = formData.startDatetime ? new Date(formData.startDatetime) : null
	if (deadline.getTime() <= Date.now()) {
		return t('attendance', 'Response deadline must be in the future')
	}
	if (start && !isNaN(start.getTime()) && deadline >= start) {
		return t('attendance', 'Response deadline must be before the appointment starts')
	}
	return null
})

function onDeadlineAbsoluteChange(value) {
	if (!value) {
		deadlineAbsolute.value = ''
		return
	}
	const date = value instanceof Date ? value : new Date(value)
	if (isNaN(date.getTime())) return
	deadlineAbsolute.value = formatDateTimeForInput(date.toISOString())
}

watch(visibilityItems, (items) => {
	Object.assign(formData, toAudienceIds(items))
})

watch(organizerItems, (selected) => {
	formData.organizers = selected.map((item) => item.value)
})

function currentUserOrganizerItem() {
	const currentUser = window.OC?.getCurrentUser?.()
	if (!currentUser?.uid) return null
	return toAudienceItem('user', { id: currentUser.uid, label: currentUser.displayName || currentUser.uid })
}

// Prefill the current user as organizer for new appointments — matches the
// server default and makes the delegation visible in the form.
function prefillCurrentUserAsOrganizer() {
	const item = currentUserOrganizerItem()
	if (!item) return
	organizerItems.value = [item]
}

async function onOrganizerSearch(query) {
	if (!query || query.length < 1) {
		organizerSearchResults.value = [...organizerItems.value]
		return
	}

	isSearchingOrganizers.value = true
	try {
		organizerSearchResults.value = await searchDirectory(query, organizerItems.value, { usersOnly: true })
	} catch (error) {
		console.error('Failed to search:', error)
		organizerSearchResults.value = [...organizerItems.value]
	} finally {
		isSearchingOrganizers.value = false
	}
}

function formatDateTimeForInput(dateTime) {
	if (!dateTime) return ''
	const date = new Date(dateTime)
	if (isNaN(date.getTime())) return ''

	const year = date.getFullYear()
	const month = String(date.getMonth() + 1).padStart(2, '0')
	const day = String(date.getDate()).padStart(2, '0')
	const hours = String(date.getHours()).padStart(2, '0')
	const minutes = String(date.getMinutes()).padStart(2, '0')

	return `${year}-${month}-${day}T${hours}:${minutes}`
}

async function loadAppointment() {
	if (!props.appointmentId) return

	loading.value = true
	try {
		const response = await axios.get(generateUrl(`/apps/attendance/api/appointments/${props.appointmentId}`))
		const appointment = response.data

		formData.name = props.mode === 'copy'
			? `${appointment.name} (${t('attendance', 'Copy')})`
			: appointment.name
		formData.description = appointment.description || ''
		formData.location = appointment.location || ''
		formData.categoryId = appointment.categoryId ?? null

		formData.isAllDay = Boolean(appointment.isAllDay)

		// For copy mode, leave dates empty
		if (props.mode === 'copy') {
			formData.startDatetime = ''
			formData.endDatetime = ''
		} else if (formData.isAllDay) {
			const [firstDay, lastDay] = allDaySpan(appointment.startDatetime, appointment.endDatetime)
			formData.startDatetime = formatDateTimeForInput(firstDay)
			formData.endDatetime = formatDateTimeForInput(addDays(lastDay, 1))
		} else {
			formData.startDatetime = formatDateTimeForInput(appointment.startDatetime)
			formData.endDatetime = formatDateTimeForInput(appointment.endDatetime)
		}

		// In edit mode we always default to the absolute picker — the stored
		// deadline is a single absolute moment and decomposing it back into
		// "X minutes/hours/..." can produce awkward numbers (e.g. "47
		// minutes"). The user can switch to relative mode explicitly if they
		// want to re-anchor it to the start. Copy mode drops the deadline
		// entirely; the new dates may be far away from the source deadline.
		hadDeadlineInitially.value = Boolean(props.mode === 'edit' && appointment.responseDeadline)
		if (hadDeadlineInitially.value) {
			deadlineMode.value = 'absolute'
			deadlineAbsolute.value = formatDateTimeForInput(appointment.responseDeadline)
		} else {
			deadlineMode.value = 'none'
			deadlineAbsolute.value = ''
		}

		// Enriched with labels by the server; the watcher copies the ids into formData.
		visibilityItems.value = toAudienceItems(appointment)

		// Load organizers (enriched data with id, label)
		const organizerList = (appointment.organizers || []).map((o) => toAudienceItem('user', o))
		// Without manage permission, organizer is the copier's only handle on
		// the new appointment; the server enforces this too, show it up front.
		const self = currentUserOrganizerItem()
		if (
			props.mode === 'copy'
			&& !permissions.canManageAppointments
			&& self
			&& !organizerList.some((o) => o.value === self.value)
		) {
			organizerList.push(self)
		}
		organizerItems.value = organizerList
		organizerSearchResults.value = [...organizerList]
		if (props.mode === 'edit') {
			initialOrganizerIds.value = organizerList.map((o) => o.value)
		}

		createTalkRoom.value = appointment.createTalkRoom === true
		allowMaybe.value = appointment.allowMaybe !== false
		maxAttendeesInput.value = appointment.maxAttendees ? String(appointment.maxAttendees) : ''
		waitlistEnabled.value = appointment.waitlistEnabled !== false
		isPublic.value = appointment.isPublic === true
		publicDescription.value = appointment.publicDescription ?? ''

		// Load notification preference for copy mode
		if (props.mode === 'copy') {
			sendNotification.value = appointment.sendNotification
		}

		// Load attachments
		attachments.value = (appointment.attachments || []).map((a) => ({
			fileId: a.fileId,
			fileName: a.fileName,
			filePath: a.filePath,
		}))

		// Load calendar reference (for edit mode, not copy)
		if (
			props.mode === 'edit'
			&& appointment.calendarUri
			&& appointment.calendarEventUid
		) {
			calendarReference.value = {
				calendarUri: appointment.calendarUri,
				calendarEventUid: appointment.calendarEventUid,
			}
		}

		// Load series info (for edit mode, not copy)
		if (props.mode === 'edit' && appointment.seriesId) {
			seriesId.value = appointment.seriesId
			seriesCount.value = appointment.seriesCount || 0
		}
	} catch (error) {
		console.error('Failed to load appointment:', error)
		showError(t('attendance', 'Error loading appointment'))
	} finally {
		loading.value = false
	}
}

async function loadTrackingGroups() {
	try {
		const response = await axios.get(generateUrl('/apps/attendance/api/admin/settings'))
		if (response.data.whitelistedGroups) {
			trackingGroups.value = response.data.whitelistedGroups
		}
		if (response.data.whitelistedTeams) {
			// Extract team IDs from team objects
			trackingTeams.value = response.data.whitelistedTeams.map((t) => t.id)
		}
	} catch (error) {
		console.debug('Could not load tracking groups:', error)
	}
}

function onAllDayChange(allDay) {
	formData.isAllDay = allDay
	if (!allDay || !startDateObject.value) return

	// Whole days from the first to the one the appointment ended on; an end at
	// midnight sharp belongs to the day before.
	const firstDay = startOfDay(startDateObject.value)
	const end = endDateObject.value ?? firstDay
	const lastDay = startOfDay(new Date(Math.max(end.getTime() - 1, firstDay.getTime())))
	formData.startDatetime = formatDateTimeForInput(firstDay)
	formData.endDatetime = formatDateTimeForInput(addDays(lastDay, 1))
}

function onStartDatetimeChange(newValue) {
	// newValue is a Date object from NcDateTimePickerNative
	formData.startDatetime = newValue
		? formatDateTimeForInput(newValue.toISOString())
		: ''
	// A day has no time to guess an end from: it ends with itself until told otherwise.
	if (formData.isAllDay && newValue && !(endDateObject.value > newValue)) {
		formData.endDatetime = formatDateTimeForInput(addDays(newValue, 1))
	}
}

function onStartDatetimeBlur() {
	// Auto-fill end datetime if not set (only on blur)
	if (formData.startDatetime && !formData.endDatetime) {
		const startDate = new Date(formData.startDatetime)
		if (!isNaN(startDate.getTime())) {
			const endDate = new Date(startDate.getTime() + 2.5 * 60 * 60 * 1000)
			formData.endDatetime = formatDateTimeForInput(endDate.toISOString())
		}
	}
}

function onEndDatetimeChange(newValue) {
	// newValue is a Date object from NcDateTimePickerNative
	formData.endDatetime = newValue
		? formatDateTimeForInput(formData.isAllDay ? addDays(newValue, 1) : newValue)
		: ''
}

function goBack() {
	emit('cancelled')
}

function removePlaceholder(placeholder) {
	visibilityItems.value = visibilityItems.value.filter((i) => i.id !== placeholder.id)
}

function addUserItem(userItem) {
	const alreadySelected = visibilityItems.value.some((i) => i.id === userItem.id)
	if (!alreadySelected) {
		// Reassign instead of .push() — the visibilityItems watcher fires only
		// on .value reassignment, not in-place array mutation.
		visibilityItems.value = [...visibilityItems.value, userItem]
	}
}

const guestCreatedHandlers = new Set()

function provisionGuestViaDialog(email) {
	// The Guests app exposes `OCA.Guests.openGuestDialog(app, shareWith)`. The
	// promise it returns never resolves for non-files/talk integrations, so we
	// listen for the `guests:user:created` bus event instead.
	if (!window.OCA?.Guests?.openGuestDialog) {
		return false
	}
	const handler = ({ username, name }) => {
		unsubscribeFromEvent('guests:user:created', handler)
		guestCreatedHandlers.delete(handler)
		const uid = username || email
		addUserItem(toAudienceItem('user', { id: uid, label: name || uid, isGuest: true }))
		showSuccess(t('attendance', 'Guest account created for {email}', { email }))
	}
	subscribeToEvent('guests:user:created', handler)
	guestCreatedHandlers.add(handler)
	try {
		window.OCA.Guests.openGuestDialog('attendance', email)
	} catch (error) {
		console.error('Failed to open Guests app dialog:', error)
		unsubscribeFromEvent('guests:user:created', handler)
		guestCreatedHandlers.delete(handler)
		return false
	}
	return true
}

async function provisionGuestAccount(placeholder) {
	const email = (placeholder.email || '').trim()
	if (!email) {
		return
	}
	removePlaceholder(placeholder)
	if (provisionGuestViaDialog(email)) {
		return
	}
	try {
		const response = await axios.post(
			generateUrl('/apps/attendance/api/guests'),
			{ email },
		)
		addUserItem(toAudienceItem('user', {
			id: response.data.userId,
			label: response.data.displayName || response.data.email,
			isGuest: response.data.isGuest,
		}))
		showSuccess(response.data.alreadyExisted
			? t('attendance', 'Added existing guest {email}', { email })
			: t('attendance', 'Guest account created for {email}', { email }))
	} catch (error) {
		console.error('Failed to create guest account:', error)
		const serverMessage = error?.response?.data?.error
		showError(serverMessage || t('attendance', 'Failed to create guest account'))
	}
}

watch(
	visibilityItems,
	(items) => {
		const placeholders = items.filter((i) => i.type === 'create-guest')
		for (const placeholder of placeholders) {
			provisionGuestAccount(placeholder)
		}
	},
	{ deep: true },
)

async function openFilePicker() {
	try {
		const picker = getFilePickerBuilder(t('attendance', 'Choose files or folders'))
			.setMultiSelect(true)
			.allowDirectories(true)
			.addButton({
				label: t('attendance', 'Attach'),
				callback: async (nodes) => {
					for (const node of nodes) {
						await addAttachment(node)
					}
				},
			})
			.build()
		await picker.pick()
	} catch (error) {
		console.debug('File picker cancelled:', error)
	}
}

function addAttachment(node) {
	if (attachments.value.some((a) => a.fileId === node.fileid)) {
		return
	}
	attachments.value.push({
		fileId: node.fileid,
		fileName: node.basename,
		filePath: node.path,
	})
}

function removeAttachment(fileId) {
	attachments.value = attachments.value.filter((a) => a.fileId !== fileId)
}

const attachmentFileIds = computed(() => attachments.value.map((a) => a.fileId))

// Left out without the switch on screen: the server keeps what is stored then.
function publicationPayload() {
	return publishingAvailable.value
		? { isPublic: isPublic.value, publicDescription: publicDescription.value }
		: {}
}

// Everything the user can change, as one comparable value. Selections are
// sorted so that removing an entry and adding it back counts as unchanged.
const formSnapshot = computed(() => JSON.stringify({
	...formData,
	location: formData.location || '',
	categoryId: formData.categoryId || null,
	visibleUsers: sorted(formData.visibleUsers),
	visibleGroups: sorted(formData.visibleGroups),
	visibleTeams: sorted(formData.visibleTeams),
	organizers: sorted(formData.organizers),
	deadline: [
		deadlineMode.value,
		deadlineRelativeValueStr.value,
		deadlineRelativeUnit.value,
		deadlineAbsolute.value,
		deadlineAbsoluteLiteral.value,
	],
	sendNotification: sendNotification.value,
	createTalkRoom: createTalkRoom.value,
	allowMaybe: allowMaybe.value,
	maxAttendees: maxAttendeesInput.value,
	waitlistEnabled: waitlistEnabled.value,
	isPublic: isPublic.value,
	publicDescription: publicDescription.value,
	attachments: attachmentFileIds.value,
	calendarReference: calendarReference.value,
	recurrence: recurrenceOccurrences.value,
}))

// What the form held when it opened or last saved; null until it has loaded.
const cleanSnapshot = ref(null)
const isDirty = computed(() => cleanSnapshot.value !== null && formSnapshot.value !== cleanSnapshot.value)
useUnsavedChanges(() => isDirty.value)

// The parent navigates away on "saved", which must not ask about the changes
// that were just written.
function emitSaved(appointmentId) {
	cleanSnapshot.value = formSnapshot.value
	emit('saved', appointmentId)
}

function toServerTimezone(datetime) {
	if (!datetime) return datetime
	const date = new Date(datetime)
	return date.toISOString()
}

function handleCalendarEventSelect(eventData) {
	formData.name = eventData.name
	formData.description = eventData.description
	formData.location = eventData.location || ''
	formData.categoryId = findCategoryIdByName(eventData.category)
	formData.startDatetime = formatDateTimeForInput(eventData.startDatetime)
	formData.endDatetime = formatDateTimeForInput(eventData.endDatetime)
	formData.isAllDay = Boolean(eventData.isAllDay)
	calendarReference.value = {
		calendarUri: eventData.calendarUri,
		calendarEventUid: eventData.calendarEventUid,
	}
}

const bulkImporting = ref(false)

async function handleBulkImport(eventDataList) {
	bulkImporting.value = true
	saving.value = true

	try {
		const appointments = eventDataList.map((eventData) => {
			const item = {
				name: eventData.name,
				description: eventData.description,
				location: eventData.location || '',
				startDatetime: toServerTimezone(eventData.startDatetime),
				endDatetime: toServerTimezone(eventData.endDatetime),
				isAllDay: Boolean(eventData.isAllDay),
				calendarUri: eventData.calendarUri,
				calendarEventUid: eventData.calendarEventUid,
			}
			const categoryId = findCategoryIdByName(eventData.category)
			if (categoryId !== null) {
				item.categoryId = categoryId
			}
			const deadline = resolveDeadlineFor(formatDateTimeForInput(eventData.startDatetime))
			if (deadline) {
				item.responseDeadline = deadline.toISOString()
			}
			return item
		})

		const response = await axios.post(
			generateUrl('/apps/attendance/api/appointments/bulk'),
			{ appointments },
		)

		const created = response.data?.created || []
		const errors = response.data?.errors || []

		if (created.length > 0) {
			showSuccess(n(
				'attendance',
				'{count} appointment created',
				'{count} appointments created',
				created.length,
				{ count: created.length },
			))
		}
		if (errors.length > 0) {
			showError(n(
				'attendance',
				'{count} appointment failed to import',
				'{count} appointments failed to import',
				errors.length,
				{ count: errors.length },
			))
		}

		emitSaved()
	} catch (error) {
		console.error('Bulk import failed:', error)
		showError(t('attendance', 'Error importing appointments'))
	} finally {
		bulkImporting.value = false
		saving.value = false
	}
}

async function handleRecurringCreate() {
	saving.value = true

	try {
		const duration = appointmentDuration.value
		// Whole days are counted in days: across a clock change they are not 24 hours long.
		const endOf = (start) => (formData.isAllDay
			? addDays(start, Math.round(duration / UNIT_MS.days))
			: new Date(start.getTime() + duration))
		const appointments = recurrenceOccurrences.value.map((occurrenceDate) => {
			const startDt = occurrenceDate.toISOString()
			const endDt = endOf(occurrenceDate).toISOString()
			const item = {
				name: formData.name,
				description: formData.description,
				location: formData.location || '',
				startDatetime: startDt,
				endDatetime: endDt,
				isAllDay: formData.isAllDay,
				visibleUsers: formData.visibleUsers || [],
				visibleGroups: formData.visibleGroups || [],
				visibleTeams: formData.visibleTeams || [],
				allowMaybe: allowMaybe.value,
				maxAttendees: attendanceLimit.value,
				waitlistEnabled: waitlistEnabled.value,
				...publicationPayload(),
			}
			if (formData.categoryId) {
				item.categoryId = formData.categoryId
			}
			const occurrenceDeadline = resolveDeadlineFor(formatDateTimeForInput(startDt))
			if (occurrenceDeadline) {
				item.responseDeadline = occurrenceDeadline.toISOString()
			}
			return item
		})

		const response = await axios.post(
			generateUrl('/apps/attendance/api/appointments/bulk'),
			{
				appointments,
				sendNotification: sendNotification.value,
				attachments: attachmentFileIds.value,
				organizers: formData.organizers || [],
			},
		)

		const created = response.data?.created || []
		const errors = response.data?.errors || []

		if (created.length > 0) {
			showSuccess(n(
				'attendance',
				'{count} appointment created',
				'{count} appointments created',
				created.length,
				{ count: created.length },
			))
		}
		if (errors.length > 0) {
			showError(n(
				'attendance',
				'{count} appointment failed to create',
				'{count} appointments failed to create',
				errors.length,
				{ count: errors.length },
			))
		}

		emitSaved()
	} catch (error) {
		console.error('Failed to create recurring appointments:', error)
		showError(t('attendance', 'Error creating appointments'))
	} finally {
		saving.value = false
	}
}

async function handleSubmit() {
	if (saving.value) return

	// Manual validation for datetime fields
	if (!formData.name?.trim()) {
		showError(t('attendance', 'Please enter an appointment name'))
		return
	}
	if (!formData.startDatetime) {
		showError(t('attendance', 'Please select a start date and time'))
		return
	}
	if (!formData.endDatetime) {
		showError(t('attendance', 'Please select an end date and time'))
		return
	}
	if (new Date(formData.endDatetime) <= new Date(formData.startDatetime)) {
		showError(t('attendance', 'End date must be after start date'))
		return
	}
	if (recurrenceWarning.value) {
		showError(recurrenceWarning.value)
		return
	}
	if (deadlineWarning.value) {
		showError(deadlineWarning.value)
		return
	}

	// Recurring creation uses bulk endpoint
	if (isRecurring.value) {
		return handleRecurringCreate()
	}

	// If editing a series appointment, show the series dialog
	if (props.mode === 'edit' && seriesId.value) {
		showSeriesDialog.value = true
		return
	}

	await saveAppointment()
}

async function handleSeriesEditConfirm(scope) {
	showSeriesDialog.value = false
	await saveAppointment(scope)
}

async function saveAppointment(scope = 'single') {
	saving.value = true

	try {
		const startDatetimeWithTz = toServerTimezone(formData.startDatetime)
		const endDatetimeWithTz = toServerTimezone(formData.endDatetime)
		// Resolve the deadline against the form's reference start. For series
		// updates the server rebases the result onto each sibling, so this
		// reference value is what we always send.
		const deadlineDate = resolveDeadlineFor(formData.startDatetime)
		const deadlineWithTz = deadlineDate
			? toServerTimezone(formatDateTimeForInput(deadlineDate.toISOString()))
			: ''

		let appointmentId = props.appointmentId

		if (props.mode === 'edit') {
			// Send responseDeadline only when it would change something:
			//   - resolved value present → set/replace.
			//   - resolved empty + had one before → '' clears it server-side.
			//   - resolved empty + never had one  → omit entirely.
			const updatePayload = {
				name: formData.name,
				description: formData.description,
				location: formData.location || '',
				categoryId: formData.categoryId || null,
				startDatetime: startDatetimeWithTz,
				endDatetime: endDatetimeWithTz,
				isAllDay: formData.isAllDay,
				visibleUsers: formData.visibleUsers || [],
				visibleGroups: formData.visibleGroups || [],
				visibleTeams: formData.visibleTeams || [],
				attachments: attachmentFileIds.value,
				createTalkRoom: createTalkRoom.value,
				allowMaybe: allowMaybe.value,
				maxAttendees: attendanceLimit.value,
				waitlistEnabled: waitlistEnabled.value,
				...publicationPayload(),
				scope,
			}
			const organizersChanged = initialOrganizerIds.value === null
				|| JSON.stringify(formData.organizers) !== JSON.stringify(initialOrganizerIds.value)
			if (organizersChanged) {
				updatePayload.organizers = formData.organizers || []
			}
			if (deadlineWithTz) {
				updatePayload.responseDeadline = deadlineWithTz
			} else if (hadDeadlineInitially.value) {
				updatePayload.responseDeadline = ''
			}
			await axios.put(
				generateUrl(`/apps/attendance/api/appointments/${props.appointmentId}`),
				updatePayload,
			)
			showSuccess(t('attendance', 'Appointment updated'))
		} else {
			// Create new appointment (or copy)
			const createPayload = {
				name: formData.name,
				description: formData.description,
				location: formData.location || '',
				categoryId: formData.categoryId || null,
				startDatetime: startDatetimeWithTz,
				endDatetime: endDatetimeWithTz,
				isAllDay: formData.isAllDay,
				visibleUsers: formData.visibleUsers || [],
				visibleGroups: formData.visibleGroups || [],
				visibleTeams: formData.visibleTeams || [],
				organizers: formData.organizers || [],
				sendNotification: sendNotification.value,
				createTalkRoom: createTalkRoom.value,
				allowMaybe: allowMaybe.value,
				maxAttendees: attendanceLimit.value,
				waitlistEnabled: waitlistEnabled.value,
				...publicationPayload(),
				calendarUri: calendarReference.value.calendarUri,
				calendarEventUid: calendarReference.value.calendarEventUid,
				attachments: attachmentFileIds.value,
			}
			if (deadlineWithTz) {
				createPayload.responseDeadline = deadlineWithTz
			}
			const response = await axios.post(
				generateUrl('/apps/attendance/api/appointments'),
				createPayload,
			)
			appointmentId = response.data?.id
			showSuccess(t('attendance', 'Appointment created'))
		}

		emitSaved(appointmentId)
	} catch (error) {
		console.error('Failed to save appointment:', error)
		// Surface server-side rule violations (e.g. organizer removal rules)
		// instead of the generic message.
		showError(error.response?.data?.error || (props.mode === 'edit'
			? t('attendance', 'Error updating appointment')
			: t('attendance', 'Error creating appointment')))
	} finally {
		saving.value = false
	}
}

onMounted(async () => {
	const loaded = Promise.all([loadTrackingGroups(), loadPermissions(), loadLocationSuggestions(), loadCategories()])
	if (props.mode === 'edit' || props.mode === 'copy') {
		await loaded
		await loadAppointment()
	} else {
		// Ahead of the loads: a new form is on screen at once, and whatever is
		// typed while they run has to count as a change.
		prefillCurrentUserAsOrganizer()
	}
	// The selection watchers copy into formData a tick later.
	await nextTick()
	cleanSnapshot.value = formSnapshot.value
})

onBeforeUnmount(() => {
	// Cancel any guest-creation listeners still waiting for a Guests-app
	// dialog that the user closed without submitting — otherwise a later
	// unrelated `guests:user:created` event would fire stale handlers.
	for (const handler of guestCreatedHandlers) {
		unsubscribeFromEvent('guests:user:created', handler)
	}
	guestCreatedHandlers.clear()
})
</script>

<style scoped lang="scss">
/* The view spans the content area so the action bar can; header, form and the
 * bar's content share the same 800px column inside it. */
.form-header,
.appointment-form,
.form-actions__content {
    max-width: 800px;
    margin-inline: auto;
    padding-inline: 20px;
}

.form-header {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-bottom: 24px;

    .header-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    h2 {
        margin: 0;
    }
}

.appointment-form {
    display: flex;
    flex-direction: column;
    gap: 24px;
    /* Keeps the selects' own z-indexes (their chevron has 999) below the bar. */
    isolation: isolate;
}

.form-section {
    display: flex;
    flex-direction: column;
    gap: 12px;
    background: var(--color-main-background);
    border: 1px solid var(--color-border);
    border-radius: var(--border-radius-large);
    padding: 20px;

    h3 {
        margin: 0 0 4px 0;
        font-size: 16px;
        font-weight: 600;
    }

    .hint-text {
        font-size: 12px;
        color: var(--color-text-maxcontrast);
        margin: 0 0 8px 0;
    }

    .visibility-warning {
        margin-top: 12px;

        a {
            text-decoration: underline;
            color: inherit;
        }
    }

    .guest-invite-hint {
        display: flex;
        align-items: center;
        gap: 6px;
        margin: 8px 0 0 0;
        font-size: 12px;
        color: var(--color-text-maxcontrast);
    }
}

.datetime-fields {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;

    @media (max-width: 600px) {
        grid-template-columns: 1fr;
    }
}

.deadline-field {
    display: flex;
    align-items: end;
    gap: 12px;
    flex-wrap: wrap;

    > :first-child {
        flex: 1;
        min-width: 200px;
    }
}

.deadline-mode-row {
    display: flex;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 8px;
}

.deadline-relative-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
}

.deadline-relative-value {
    flex: 0 0 110px;
    max-width: 110px;
}

/* Match the native <select>'s outer height (border-box, 1px border top
 * and bottom = clickable-area + 2px) with the NcTextField wrapper so the
 * two controls share a baseline. */
.deadline-relative-value :deep(.input-field__main-wrapper) {
    min-height: calc(var(--default-clickable-area, 34px) + 2px);
}

.deadline-relative-unit {
    flex: 0 0 150px;
    max-width: 150px;
    height: calc(var(--default-clickable-area, 34px) + 2px);
    padding: 0 32px 0 12px;
    border: 1px solid var(--color-border-dark, #ccc);
    border-radius: var(--border-radius-element, var(--border-radius, 4px));
    background-color: var(--color-main-background, #fff);
    color: var(--color-main-text, #000);
    font: inherit;
    /* Replace the default arrow with one positioned by us so the trigger
     * matches the rest of the form's controls. */
    appearance: none;
    -webkit-appearance: none;
    background-image: url("data:image/svg+xml;charset=utf-8,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 8px center;
}

.deadline-relative-unit:focus {
    outline: 2px solid var(--color-primary-element, var(--color-primary));
    outline-offset: 1px;
}

.deadline-relative-suffix {
    color: var(--color-text-maxcontrast);
}

.deadline-warning {
    color: var(--color-warning);
    margin-top: 4px;
}

.form-field {
    display: flex;
    flex-direction: column;
    gap: 5px;

    label {
        font-weight: 600;
        font-size: 14px;
        color: var(--color-main-text);
    }
}

.category-option {
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.apply-template {
    align-self: flex-start;
}

.attachment-list {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    min-height: 32px;
    padding: 4px 0;
    margin-bottom: 8px;

    .no-attachments {
        color: var(--color-text-maxcontrast);
        font-size: 13px;
    }
}

/* Stays at the bottom edge while the form scrolls, so saving never depends on
 * reaching the end of the page. */
.form-actions {
    position: sticky;
    bottom: 0;
    z-index: 10;
    margin-top: 24px;
    background: var(--color-main-background);
    border-top: 1px solid var(--color-border);
    box-shadow: 0 -4px 12px -4px var(--color-box-shadow);
}

.form-actions__content {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: flex-end;
    gap: 10px;
    padding-block: 12px;
}

.form-actions__hint {
    margin-inline-end: auto;
    color: var(--color-text-maxcontrast);
}

.series-info-header {
    display: flex;
    align-items: center;
    gap: 8px;

    h3 {
        margin: 0;
    }
}

.calendar-link-header {
    display: flex;
    align-items: center;
    gap: 8px;

    h3 {
        margin: 0;
    }

    .auto-sync-chip-link {
        text-decoration: none;
    }
}
</style>
