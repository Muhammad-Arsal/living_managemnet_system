<div class="modal fade lms-diary-modal" id="lmsDiaryModal" tabindex="-1" aria-labelledby="lmsDiaryModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
        <form class="modal-content" id="lmsDiaryForm" novalidate>
            <div class="modal-header lms-diary-modal__header">
                <div class="lms-diary-modal__heading">
                    <div class="min-w-0">
                        <h5 class="modal-title" id="lmsDiaryModalTitle">New event</h5>
                        <p class="lms-diary-modal__meta mb-0" data-diary-meta></p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body lms-diary-modal__body">
                <div class="alert alert-danger d-none" data-diary-errors role="alert"></div>
                <div class="alert alert-info d-none small" data-diary-readonly>
                    You can view this event, but only its creator{{ $isAdminPanel ? '' : ' or an admin' }} can change it.
                </div>

                <section class="lms-diary-section">
                    <div class="lms-diary-field">
                        <label for="diary_event_type_id" class="lms-diary-label">Event type</label>
                        <select class="form-select lms-diary-input" id="diary_event_type_id" name="event_type_id" required>
                            <option value="">Choose an event type</option>
                            @foreach ($eventTypes as $eventType)
                                <option value="{{ $eventType->id }}">{{ $eventType->name }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback" data-error-for="event_type_id"></div>
                    </div>

                    <div class="lms-diary-when">
                        <div class="lms-diary-field">
                            <label class="lms-diary-label" for="diary_start_at">Start</label>
                            <input type="text" class="form-control lms-diary-input lms-diary-datetime-input" id="diary_start_at" name="start_at" placeholder="Pick date & time" autocomplete="off" required>
                            <div class="invalid-feedback" data-error-for="start_at"></div>
                        </div>
                        <div class="lms-diary-field">
                            <label class="lms-diary-label" for="diary_end_at">End</label>
                            <input type="text" class="form-control lms-diary-input lms-diary-datetime-input" id="diary_end_at" name="end_at" placeholder="Pick date & time" autocomplete="off" required>
                            <div class="invalid-feedback" data-error-for="end_at"></div>
                        </div>
                    </div>

                    <div class="lms-diary-field">
                        <label for="diary_note" class="lms-diary-label">Note <span class="lms-diary-label__optional">optional</span></label>
                        <textarea class="form-control lms-diary-input lms-diary-input--area" id="diary_note" name="note" rows="3" maxlength="5000" placeholder="Add details, location or agenda"></textarea>
                        <div class="invalid-feedback" data-error-for="note"></div>
                    </div>
                </section>

                <section class="lms-diary-section">
                    <div class="lms-diary-section__head">
                        <h6 class="lms-diary-section__title">People</h6>
                        <p class="lms-diary-section__sub">They get an email and in-app notification when you save.</p>
                    </div>
                    <div class="lms-diary-field-grid">
                        <div class="lms-diary-field">
                            <span class="lms-diary-label">Admins</span>
                            <div class="lms-people-picker" data-people-picker="admins">
                                <select id="diary_assigned_admin_ids" name="assigned_admin_ids" multiple hidden tabindex="-1" aria-hidden="true">
                                    @foreach ($admins as $admin)
                                        <option value="{{ $admin->id }}">{{ $admin->name }}</option>
                                    @endforeach
                                </select>
                                <div class="lms-people-picker__well">
                                    <div class="lms-people-picker__chips" data-picker-chips></div>
                                    <button type="button" class="lms-people-picker__add" data-picker-toggle aria-expanded="false">
                                        <i class="iconify" data-icon="bx:bx-user-plus" aria-hidden="true"></i>
                                        <span data-picker-add-label>Add</span>
                                    </button>
                                </div>
                                <div class="lms-people-picker__menu" data-picker-menu hidden role="listbox"></div>
                            </div>
                            <div class="invalid-feedback" data-error-for="assigned_admin_ids"></div>
                        </div>
                        <div class="lms-diary-field">
                            <span class="lms-diary-label">Staff</span>
                            <div class="lms-people-picker" data-people-picker="staff">
                                <select id="diary_assigned_staff_ids" name="assigned_staff_ids" multiple hidden tabindex="-1" aria-hidden="true">
                                    @foreach ($staffMembers as $staffMember)
                                        <option value="{{ $staffMember->id }}">{{ $staffMember->name }}</option>
                                    @endforeach
                                </select>
                                <div class="lms-people-picker__well">
                                    <div class="lms-people-picker__chips" data-picker-chips></div>
                                    <button type="button" class="lms-people-picker__add" data-picker-toggle aria-expanded="false">
                                        <i class="iconify" data-icon="bx:bx-user-plus" aria-hidden="true"></i>
                                        <span data-picker-add-label>Add</span>
                                    </button>
                                </div>
                                <div class="lms-people-picker__menu" data-picker-menu hidden role="listbox"></div>
                            </div>
                            <div class="invalid-feedback" data-error-for="assigned_staff_ids"></div>
                        </div>
                    </div>
                </section>

                <section class="lms-diary-section">
                    <div class="lms-diary-section__head">
                        <h6 class="lms-diary-section__title">Options</h6>
                    </div>

                    <div class="lms-diary-field">
                        <label for="diary_notification" class="lms-diary-label">Reminder</label>
                        <select class="form-select lms-diary-input" id="diary_notification" name="notification">
                            @foreach ($notificationOptions as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <p class="lms-diary-option__hint mb-0 mt-1">You and assigned people get an email and bell notification at that time.</p>
                        <div class="invalid-feedback" data-error-for="notification"></div>
                    </div>

                    <div class="lms-diary-option" data-option-private>
                        <div class="lms-diary-option__main">
                            <div class="lms-diary-option__icon" aria-hidden="true">
                                <i class="iconify" data-icon="bx:bx-lock-alt"></i>
                            </div>
                            <div class="lms-diary-option__copy">
                                <label class="lms-diary-option__title" for="diary_is_private">Private</label>
                                <p class="lms-diary-option__hint mb-0">Only you see this in the calendar. Assigned people still get the email.</p>
                            </div>
                            <div class="form-check form-switch lms-diary-option__switch mb-0">
                                <input class="form-check-input" type="checkbox" role="switch" id="diary_is_private" name="is_private" value="1">
                            </div>
                        </div>
                    </div>

                    <div class="lms-diary-option" data-option-repeat>
                        <div class="lms-diary-option__main">
                            <div class="lms-diary-option__icon" aria-hidden="true">
                                <i class="iconify" data-icon="bx:bx-refresh"></i>
                            </div>
                            <div class="lms-diary-option__copy">
                                <label class="lms-diary-option__title" for="diary_is_recurring">Repeat</label>
                                <p class="lms-diary-option__hint mb-0">Daily = every day. Weekly = once a week on this weekday.</p>
                            </div>
                            <div class="form-check form-switch lms-diary-option__switch mb-0">
                                <input class="form-check-input" type="checkbox" role="switch" id="diary_is_recurring" name="is_recurring" value="1">
                            </div>
                        </div>
                        <div class="lms-diary-option__extra" data-recurrence-fields hidden>
                            <div class="lms-diary-field-grid">
                                <div class="lms-diary-field">
                                    <label for="diary_recurrence_frequency" class="lms-diary-label">Frequency</label>
                                    <select class="form-select lms-diary-input" id="diary_recurrence_frequency" name="recurrence_frequency">
                                        @foreach ($frequencyOptions as $value => $label)
                                            <option value="{{ $value }}" @selected($value === 'weekly')>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <div class="invalid-feedback" data-error-for="recurrence_frequency"></div>
                                </div>
                                <div class="lms-diary-field">
                                    <label for="diary_repeat_until" class="lms-diary-label">Until</label>
                                    <input type="text" class="form-control lms-diary-input lms-diary-date-input" id="diary_repeat_until" name="repeat_until" placeholder="Pick end date" autocomplete="off">
                                    <div class="invalid-feedback" data-error-for="repeat_until"></div>
                                </div>
                            </div>
                            <p class="lms-diary-option__note mb-0" data-recurrence-hint>Occurrences are created from the start date through the until date.</p>
                        </div>
                    </div>

                    <div class="lms-diary-option" data-scope-group hidden>
                        <div class="lms-diary-option__copy px-1 pb-2">
                            <p class="lms-diary-option__title mb-1">Apply changes to</p>
                            <p class="lms-diary-option__hint mb-2">This event is part of a series.</p>
                            <div class="d-flex flex-column flex-sm-row gap-2 gap-sm-4">
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="radio" name="scope" id="diary_scope_occurrence" value="occurrence" checked>
                                    <label class="form-check-label" for="diary_scope_occurrence">This occurrence only</label>
                                </div>
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="radio" name="scope" id="diary_scope_series" value="series">
                                    <label class="form-check-label" for="diary_scope_series">This and future occurrences</label>
                                </div>
                            </div>
                            <div class="invalid-feedback d-block" data-error-for="scope"></div>
                        </div>
                    </div>
                </section>
            </div>

            <div class="modal-footer lms-diary-modal__footer">
                <div class="lms-diary-modal__delete" data-delete-zone hidden>
                    <button type="button" class="btn btn-outline-danger" data-diary-delete>
                        <i class="iconify" data-icon="bx:bx-trash"></i> Delete
                    </button>
                    <div class="lms-diary-modal__confirm" data-delete-confirm hidden>
                        <span>Delete <span data-delete-scope-label>this event</span>?</span>
                        <button type="button" class="btn btn-danger btn-sm" data-diary-delete-confirm>Delete</button>
                        <button type="button" class="btn btn-link btn-sm" data-diary-delete-cancel>Keep</button>
                    </div>
                </div>
                <div class="lms-diary-modal__actions">
                    <button type="button" class="btn btn-light lms-diary-btn-cancel" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary lms-diary-btn-save" data-diary-save>
                        <span class="spinner-border spinner-border-sm d-none" data-save-spinner role="status" aria-hidden="true"></span>
                        <span>Save event</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
