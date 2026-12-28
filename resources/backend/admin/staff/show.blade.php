@extends('backend::'.backend_panel().'.layouts.app')

@section('title', $staff->name)

@php
    $diaryColor = strtoupper((string) ($staff->profile?->diary_color ?: '#2563EB'));
    if (! preg_match('/^#[0-9A-F]{6}$/', $diaryColor)) {
        $diaryColor = '#2563EB';
    }
@endphp

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card lms-page-card lms-record">
                <div class="card-header lms-page-header lms-record__header">
                    <a href="{{ panel_route('staff.index') }}" class="lms-page-header__back">
                        <i class="iconify" data-icon="bx:bx-chevron-left"></i>
                        Staff
                    </a>
                    <div class="lms-record__identity">
                        <div class="lms-record__person">
                            <span class="lms-person__initials lms-record__avatar">{{ $staff->initials }}</span>
                            <div class="lms-record__who">
                                <h5 class="lms-page-header__title">{{ $staff->name }}</h5>
                                <p class="lms-page-header__subtitle">{{ $staff->email }}</p>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 align-items-center">
                            @if ($staff->hasVerifiedEmail())
                                <span class="lms-badge lms-badge--success"><span class="lms-badge__dot"></span>Verified</span>
                            @else
                                <span class="lms-badge lms-badge--warning"><span class="lms-badge__dot"></span>Unverified</span>
                            @endif
                            @if ($staff->is_active)
                                <span class="lms-badge lms-badge--success"><span class="lms-badge__dot"></span>Active</span>
                            @else
                                <span class="lms-badge lms-badge--muted"><span class="lms-badge__dot"></span>Inactive</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <dl class="lms-facts mb-0">
                        <div>
                            <dt>Name</dt>
                            <dd>{{ $staff->name }}</dd>
                        </div>
                        <div>
                            <dt>Email</dt>
                            <dd>{{ $staff->email }}</dd>
                        </div>
                        <div>
                            <dt>Job title</dt>
                            <dd>{{ $staff->profile?->job_title ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt>Phone</dt>
                            <dd>{{ $staff->profile?->phone ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt>Diary colour</dt>
                            <dd>
                                <span class="d-inline-flex align-items-center gap-2">
                                    <span aria-hidden="true" style="display:inline-block;width:0.9rem;height:0.9rem;border-radius:999px;background:{{ $diaryColor }};border:1px solid rgba(15,23,42,.12);"></span>
                                    {{ $diaryColor }}
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt>Last login</dt>
                            <dd>{{ $staff->last_login_at?->format('d M Y, H:i') ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt>Created</dt>
                            <dd>{{ $staff->created_at?->format('d M Y') ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt>Bio</dt>
                            <dd>{{ $staff->profile?->bio ?: '—' }}</dd>
                        </div>
                    </dl>

                    @include('backend::partials.record-edit-footer', [
                        'editUrl' => panel_route('staff.edit', $staff),
                    ])
                </div>
            </div>
        </div>
    </div>
@endsection
