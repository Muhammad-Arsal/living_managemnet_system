@extends('backend::'.backend_panel().'.layouts.app')

@section('title', 'Diary')

@section('styles')
    <link rel="stylesheet" href="{{ asset('vendor/flatpickr/flatpickr.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/backend/diary-calendar.css') }}?v={{ filemtime(public_path('css/backend/diary-calendar.css')) }}">
@endsection

@php
    $isAdminPanel = backend_panel() === 'admin';
@endphp

@section('content')
    <div class="lms-diary" id="lmsDiary">
        <aside class="lms-diary__rail" aria-label="Diary options">
            <div class="lms-diary__section">
                <p class="lms-diary__section-title" id="diaryModeLabel">Calendar</p>
                <div class="btn-group w-100 lms-diary__mode" role="group" aria-labelledby="diaryModeLabel">
                    <input type="radio" class="btn-check" name="diary_mode" id="diaryModePersonal" value="personal" autocomplete="off" @checked($mode === \App\Enums\DiaryCalendarMode::Personal)>
                    <label class="btn btn-outline-secondary" for="diaryModePersonal">
                        <i class="iconify" data-icon="bx:bx-user"></i> Personal
                    </label>
                    <input type="radio" class="btn-check" name="diary_mode" id="diaryModeBranch" value="branch" autocomplete="off" @checked($mode === \App\Enums\DiaryCalendarMode::Branch)>
                    <label class="btn btn-outline-secondary" for="diaryModeBranch">
                        <i class="iconify" data-icon="bx:bx-buildings"></i> Branch
                    </label>
                </div>
                <p class="lms-diary__hint" data-mode-hint="personal" @if ($mode !== \App\Enums\DiaryCalendarMode::Personal) hidden @endif>
                    Events you created or were added to.
                </p>
                <p class="lms-diary__hint" data-mode-hint="branch" @if ($mode !== \App\Enums\DiaryCalendarMode::Branch) hidden @endif>
                    @if ($isAdminPanel)
                        Every non-private Admin and Staff event, plus your own and those you were added to.
                    @else
                        Your events and the ones you were added to. Colleagues' events stay with them unless you are invited.
                    @endif
                </p>
            </div>

            <div class="lms-diary__section">
                <p class="lms-diary__section-title">Event types</p>
                @if ($eventTypes->isNotEmpty())
                    <ul class="lms-diary__legend" aria-label="Filter by event type">
                        @foreach ($eventTypes as $eventType)
                            <li>
                                <button type="button" class="lms-diary__legend-item" data-type-toggle="{{ $eventType->id }}" aria-pressed="true" title="Show or hide {{ $eventType->name }}">
                                    <span class="lms-diary__swatch" style="--lms-swatch: #94a3b8;" aria-hidden="true"></span>
                                    <span class="lms-diary__legend-name">{{ $eventType->name }}</span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="lms-diary__hint mb-0">
                        No active event types yet.
                        @if ($isAdminPanel)
                            <a href="{{ route('admin.settings.event-types.create') }}">Add one in Settings</a>.
                        @else
                            Ask an admin to add one.
                        @endif
                    </p>
                @endif
            </div>
        </aside>

        <section class="lms-diary__main" aria-label="Calendar">
            <div class="lms-diary__toolbar">
                <div class="lms-diary__toolbar-copy">
                    <h1 class="lms-diary__toolbar-title">Diary</h1>
                    <p class="lms-diary__toolbar-subtitle">Schedule and manage events</p>
                </div>
                <button type="button" class="btn btn-primary lms-diary__new" data-diary-new>
                    <i class="iconify" data-icon="bx:bx-plus"></i>
                    <span>New event</span>
                </button>
            </div>
            <div class="lms-diary__loading" data-diary-loading hidden>
                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                <span>Loading…</span>
            </div>
            <div class="alert alert-warning mx-3 mb-0 d-none" data-diary-fallback role="alert">
                The calendar could not be loaded. Check your connection and refresh the page.
            </div>
            <div class="lms-diary__calendar" id="lmsDiaryCalendar"></div>
        </section>
    </div>

    @include('backend::admin.diary.partials.entry-modal')

    <div class="toast-container position-fixed bottom-0 end-0 p-3">
        <div class="toast align-items-center lms-diary-toast border-0" id="lmsDiaryToast" role="status" aria-live="polite" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body" data-toast-body></div>
                <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    @if (file_exists(public_path('vendor/fullcalendar/index.global.min.js')))
        <script src="{{ asset('vendor/fullcalendar/index.global.min.js') }}"></script>
    @else
        <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
    @endif
    <script src="{{ asset('vendor/flatpickr/flatpickr.min.js') }}"></script>
    @php
        $diaryConfig = [
            'mode' => $mode->value,
            'initialDate' => $initialDate,
            'focusEntryId' => $focusEntryId,
            'isAdminPanel' => $isAdminPanel,
            'urls' => [
                'events' => panel_route('diary.events'),
                'store' => panel_route('diary.store'),
                'base' => panel_route('diary.index'),
            ],
        ];
    @endphp
    <script>
        window.LmsDiaryConfig = @json($diaryConfig);
    </script>
    <script src="{{ asset('js/backend/diary-calendar.js') }}?v={{ filemtime(public_path('js/backend/diary-calendar.js')) }}"></script>
@endsection
