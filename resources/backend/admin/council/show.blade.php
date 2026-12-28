@extends('backend::'.backend_panel().'.layouts.app')

@section('title', $council->name)

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card lms-page-card lms-record">
                <div class="card-header lms-page-header lms-record__header">
                    <a href="{{ panel_route('council.index') }}" class="lms-page-header__back">
                        <i class="iconify" data-icon="bx:bx-chevron-left"></i>
                        Council
                    </a>
                    <div class="lms-record__identity">
                        <div class="lms-record__person">
                            <span class="lms-person__initials lms-record__avatar">{{ $council->initials }}</span>
                            <div class="lms-record__who">
                                <h5 class="lms-page-header__title">{{ $council->name }}</h5>
                                <p class="lms-page-header__subtitle">{{ $council->email }}</p>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 align-items-center">
                            @if ($council->hasVerifiedEmail())
                                <span class="lms-badge lms-badge--success"><span class="lms-badge__dot"></span>Verified</span>
                            @else
                                <span class="lms-badge lms-badge--warning"><span class="lms-badge__dot"></span>Unverified</span>
                            @endif
                            @if ($council->is_active)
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
                            <dd>{{ $council->name }}</dd>
                        </div>
                        <div>
                            <dt>Email</dt>
                            <dd>{{ $council->email }}</dd>
                        </div>
                        <div>
                            <dt>Organisation</dt>
                            <dd>{{ $council->profile?->organization ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt>Phone</dt>
                            <dd>{{ $council->profile?->phone ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt>Last login</dt>
                            <dd>{{ $council->last_login_at?->format('d M Y, H:i') ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt>Created</dt>
                            <dd>{{ $council->created_at?->format('d M Y') ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt>Bio</dt>
                            <dd>{{ $council->profile?->bio ?: '—' }}</dd>
                        </div>
                    </dl>

                    @include('backend::partials.record-edit-footer', [
                        'editUrl' => panel_route('council.edit', $council),
                    ])
                </div>
            </div>
        </div>
    </div>
@endsection
