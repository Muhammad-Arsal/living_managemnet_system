@extends('backend::'.backend_panel().'.layouts.app')

@section('title', $tenant->full_name)

@php
    $current = $tenant->currentTenancy;
@endphp

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card lms-page-card lms-record">
                <div class="card-header lms-page-header lms-record__header">
                    <a href="{{ panel_route('tenants.index') }}" class="lms-page-header__back">
                        <i class="iconify" data-icon="bx:bx-chevron-left"></i>
                        Tenants
                    </a>
                    <div class="lms-record__identity">
                        <div class="lms-record__person">
                            <span class="lms-person__initials lms-record__avatar">{{ $tenant->initials }}</span>
                            <div class="lms-record__who">
                                <h5 class="lms-page-header__title">{{ $tenant->full_name }}</h5>
                                <p class="lms-page-header__subtitle">{{ $tenant->mobile_number }} · {{ $tenant->email }}</p>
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
                            <dt>First name</dt>
                            <dd>{{ $tenant->first_name }}</dd>
                        </div>
                        <div>
                            <dt>Last name</dt>
                            <dd>{{ $tenant->last_name }}</dd>
                        </div>
                        <div>
                            <dt>Mobile number</dt>
                            <dd>{{ $tenant->mobile_number }}</dd>
                        </div>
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

                    <section class="lms-record__section">
                        <div class="lms-record__section-head">
                            <h6>Onboarding</h6>
                        </div>
                        @if ($tenant->currentOnboarding())
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                <div>
                                    <p class="mb-1">{{ $tenant->onboardingStatus()->label() }}
                                        · {{ $tenant->currentOnboarding()->progress_percent }}%
                                        @if ($tenant->currentOnboarding()->last_saved_at)
                                            · last saved {{ $tenant->currentOnboarding()->last_saved_at->format('d M Y H:i') }}
                                        @endif
                                    </p>
                                    <p class="text-muted small mb-0">
                                        {{ $tenant->currentOnboarding()->placementLabel() }}
                                        @unless ($tenant->isCurrent())
                                            · tenant is allocated when onboarding is submitted
                                        @endunless
                                    </p>
                                </div>
                                <a href="{{ panel_route('tenants.onboarding.show', ['tenant' => $tenant, 'step' => $tenant->currentOnboarding()?->current_step ?? 1]) }}" class="btn btn-primary">
                                    {{ $tenant->onboardingStatus()->actionLabel() }}
                                </a>
                            </div>
                        @elseif ($tenant->canOnboardToProperty())
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                <p class="text-muted mb-0">Choose a property, complete RH1–RH22, then submit to allocate the tenant.</p>
                                <a href="{{ panel_route('tenants.edit', ['tenant' => $tenant, 'tab' => 'current']) }}" class="btn btn-primary">Onboard to property</a>
                            </div>
                        @else
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                <p class="text-muted mb-0">This tenant is allocated. Complete any outstanding onboarding documents.</p>
                                <a href="{{ panel_route('tenants.onboarding.show', $tenant) }}" class="btn btn-primary">Onboard Tenant</a>
                            </div>
                        @endif
                    </section>

                    <section class="lms-record__section">
                        <div class="lms-record__section-head">
                            <h6>Current property</h6>
                        </div>
                        @if ($current?->property)
                            <div class="lms-occupancy-strip">
                                <div class="lms-occupancy-strip__identity">
                                    <span class="lms-occupancy-strip__icon"><i class="iconify" data-icon="bx:bx-building-house"></i></span>
                                    <div>
                                        <p class="lms-occupancy-strip__label">Current property</p>
                                        <p class="lms-occupancy-strip__title">{{ $current->property->name }}</p>
                                        <p class="lms-occupancy-strip__meta">
                                            {{ $current->locationLabel() }} · {{ $current->property->postcode }} · started {{ $current->started_on->format('d M Y') }}
                                        </p>
                                    </div>
                                </div>
                                <a href="{{ panel_route('properties.show', $current->property) }}" class="lms-filter-btn lms-filter-btn--ghost">View property</a>
                            </div>
                            <dl class="lms-facts mt-3">
                                <div>
                                    <dt>Address</dt>
                                    <dd>{{ $current->property->formattedAddress() }}</dd>
                                </div>
                                <div>
                                    <dt>Support sessions / week</dt>
                                    <dd>@include('backend::partials.weekly-frequency-label', ['count' => $current->visits_per_week])</dd>
                                </div>
                                <div>
                                    <dt>Housing management checks / week</dt>
                                    <dd>@include('backend::partials.weekly-frequency-label', ['count' => $current->housing_checks_per_week])</dd>
                                </div>
                                <div>
                                    <dt>Support worker</dt>
                                    <dd>{{ $current->supportStaff?->name ?? 'Unassigned' }}</dd>
                                </div>
                                <div>
                                    <dt>Support plan review</dt>
                                    <dd>Every 3 months{{ $current->support_plan_reviewed_on ? ' · last '.$current->support_plan_reviewed_on->format('d M Y') : '' }}</dd>
                                </div>
                                <div>
                                    <dt>Risk assessment review</dt>
                                    <dd>Every 3 months{{ $current->risk_assessment_reviewed_on ? ' · last '.$current->risk_assessment_reviewed_on->format('d M Y') : '' }}</dd>
                                </div>
                                <div>
                                    <dt>Resident review</dt>
                                    <dd>Every 3 months{{ $current->resident_review_reviewed_on ? ' · last '.$current->resident_review_reviewed_on->format('d M Y') : '' }}</dd>
                                </div>
                            </dl>
                        @elseif ($tenant->currentOnboarding()?->placementProperty())
                            <div class="lms-occupancy-strip lms-occupancy-strip--vacant">
                                <div class="lms-occupancy-strip__identity">
                                    <span class="lms-occupancy-strip__icon"><i class="iconify" data-icon="bx:bx-building-house"></i></span>
                                    <div>
                                        <p class="lms-occupancy-strip__label">Onboarding placement</p>
                                        <p class="lms-occupancy-strip__title">{{ $tenant->currentOnboarding()->placementLabel() }}</p>
                                        <p class="lms-occupancy-strip__meta">
                                            Move-in {{ $tenant->currentOnboarding()->move_in_on?->format('d M Y') ?? '—' }}
                                            · allocated when onboarding is submitted
                                        </p>
                                    </div>
                                </div>
                                <a href="{{ panel_route('tenants.onboarding.show', ['tenant' => $tenant, 'step' => $tenant->currentOnboarding()->current_step]) }}" class="btn btn-primary">Continue Onboarding</a>
                            </div>
                        @else
                            <div class="lms-record-empty">
                                <span class="lms-record-empty__icon"><i class="iconify" data-icon="bx:bx-home-alt"></i></span>
                                <div>
                                    <p class="lms-record-empty__title">No current property</p>
                                    <p class="lms-record-empty__text">Onboard this tenant to a property to allocate them.</p>
                                </div>
                            </div>
                        @endif
                    </section>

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
                                            <p class="lms-stay__name">{{ $tenancy->property?->name ?? 'Property removed' }}</p>
                                            <p class="lms-stay__meta">{{ $tenancy->locationLabel() }}@if ($tenancy->property) · {{ $tenancy->property->postcode }}@endif</p>
                                        </div>
                                        <div class="lms-stay__when">
                                            <p>{{ $tenancy->started_on->format('d M Y') }} — {{ $tenancy->ended_on?->format('d M Y') ?? 'Present' }}</p>
                                            <span class="lms-badge {{ $tenancy->isCurrent() ? 'lms-badge--success' : 'lms-badge--muted' }}">
                                                <span class="lms-badge__dot"></span>{{ $tenancy->statusLabel() }}
                                            </span>
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                        @else
                            <div class="lms-record-empty">
                                <span class="lms-record-empty__icon"><i class="iconify" data-icon="bx:bx-time-five"></i></span>
                                <div>
                                    <p class="lms-record-empty__title">No tenancy records</p>
                                    <p class="lms-record-empty__text">Nothing has been recorded for this tenant.</p>
                                </div>
                            </div>
                        @endif
                    </section>

                    <section class="lms-record__section">
                        <div class="lms-record__section-head">
                            <h6>Documents</h6>
                            <span>{{ $tenant->documents->count() }}</span>
                        </div>
                        @include('backend::partials.document-folders', [
                            'documents' => $tenant->documents,
                            'listPartial' => 'backend::admin.partials.documents-list-readonly',
                            'viewRouteName' => backend_panel().'.tenants.documents.view',
                            'downloadRouteName' => backend_panel().'.tenants.documents.download',
                            'parent' => $tenant,
                        ])
                    </section>

                    @include('backend::partials.record-edit-footer', [
                        'editUrl' => panel_route('tenants.edit', $tenant),
                    ])
                </div>
            </div>
        </div>
    </div>
@endsection
