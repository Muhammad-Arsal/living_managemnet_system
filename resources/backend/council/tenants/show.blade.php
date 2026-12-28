@extends('backend::council.layouts.app')

@section('title', $tenant->full_name)

@php
    $current = $tenant->currentTenancy;
@endphp

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card lms-page-card lms-record">
                <div class="card-header lms-page-header lms-record__header">
                    <a href="{{ route('council.tenants.index') }}" class="lms-page-header__back">
                        <i class="iconify" data-icon="bx:bx-chevron-left"></i>
                        Tenants
                    </a>
                    <div class="lms-record__identity">
                        <div class="lms-record__person">
                            <span class="lms-person__initials lms-record__avatar">{{ $tenant->initials }}</span>
                            <div class="lms-record__who">
                                <h5 class="lms-page-header__title">{{ $tenant->full_name }}</h5>
                                <p class="lms-page-header__subtitle">{{ $tenant->mobile_number }}</p>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 align-items-center">
                            @include('backend::partials.tenant-status-badge', ['tenant' => $tenant])
                            @include('backend::partials.onboarding-status-badge', ['tenant' => $tenant])
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <dl class="lms-facts mb-4">
                        <div>
                            <dt>Email</dt>
                            <dd>{{ $tenant->email }}</dd>
                        </div>
                        <div>
                            <dt>Date of birth</dt>
                            <dd>{{ $tenant->date_of_birth?->format('d M Y') ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt>National Insurance number</dt>
                            <dd>{{ $tenant->national_insurance_number ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt>Signature</dt>
                            <dd>
                                @if ($tenant->signature_url)
                                    <img src="{{ $tenant->signature_url }}" alt="{{ $tenant->full_name }} signature" class="lms-tenant-signature__image">
                                @else
                                    —
                                @endif
                            </dd>
                        </div>
                    </dl>

                    @if ($current)
                        <dl class="lms-facts">
                            <div>
                                <dt>Current property</dt>
                                <dd>{{ $current->property->name }}</dd>
                            </div>
                            <div>
                                <dt>Location</dt>
                                <dd>{{ $current->locationLabel() }}</dd>
                            </div>
                            <div>
                                <dt>Address</dt>
                                <dd>{{ $current->property->formattedAddress() }}</dd>
                            </div>
                            <div>
                                <dt>Since</dt>
                                <dd>{{ $current->started_on->format('d M Y') }}</dd>
                            </div>
                        </dl>
                    @else
                        <div class="lms-record-empty">
                            <span class="lms-record-empty__icon">
                                <i class="iconify" data-icon="bx:bx-home-alt"></i>
                            </span>
                            <div>
                                <p class="lms-record-empty__title">No current property</p>
                                <p class="lms-record-empty__text">This tenant has no active tenancy.</p>
                            </div>
                        </div>
                    @endif

                    <section class="lms-record__section">
                        <div class="lms-record__section-head">
                            <h6>Tenancy history</h6>
                            <span>{{ $tenant->tenancies->count() }}</span>
                        </div>
                        @if ($tenant->tenancies->isNotEmpty())
                            <ol class="lms-stays">
                                @foreach ($tenant->tenancies as $tenancy)
                                    <li class="lms-stay @if ($tenancy->isCurrent()) lms-stay--current @endif">
                                        <span class="lms-stay__mark" aria-hidden="true"></span>
                                        <div class="lms-stay__place">
                                            <p class="lms-stay__name">{{ $tenancy->property->name }}</p>
                                            <p class="lms-stay__meta">{{ $tenancy->locationLabel() }} · {{ $tenancy->property->postcode }}</p>
                                        </div>
                                        <div class="lms-stay__when">
                                            <p>{{ $tenancy->started_on->format('d M Y') }} — {{ $tenancy->ended_on?->format('d M Y') ?? 'Present' }}</p>
                                            @if ($tenancy->isCurrent())
                                                <span class="lms-badge lms-badge--success"><span class="lms-badge__dot"></span>{{ $tenancy->statusLabel() }}</span>
                                            @else
                                                <span class="lms-badge lms-badge--muted"><span class="lms-badge__dot"></span>{{ $tenancy->statusLabel() }}</span>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                        @else
                            <div class="lms-record-empty">
                                <span class="lms-record-empty__icon">
                                    <i class="iconify" data-icon="bx:bx-time-five"></i>
                                </span>
                                <div>
                                    <p class="lms-record-empty__title">No tenancy records</p>
                                    <p class="lms-record-empty__text">Nothing has been recorded for this tenant.</p>
                                </div>
                            </div>
                        @endif
                    </section>

                    <section class="lms-record__section">
                        <div class="lms-record__section-head">
                            <h6>Onboarding</h6>
                        </div>
                        <p class="mb-2">{{ $tenant->onboardingStatus()->label() }}</p>
                        <a href="{{ route('council.tenants.onboarding.show', $tenant) }}" class="lms-filter-btn lms-filter-btn--ghost">View onboarding</a>
                    </section>

                    <section class="lms-record__section">
                        <div class="lms-record__section-head">
                            <h6>Documents</h6>
                            <span>{{ $tenant->documents->count() }}</span>
                        </div>
                        @include('backend::partials.document-folders', [
                            'documents' => $tenant->documents,
                            'listPartial' => 'backend::council.tenants.partials.documents',
                            'tenant' => $tenant,
                            'emptyText' => 'Nothing has been uploaded or generated for this tenant.',
                        ])
                    </section>
                </div>
            </div>
        </div>
    </div>
@endsection
