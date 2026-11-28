@extends('backend::council.layouts.app')

@section('title', $tenant->full_name)

@php
    $current = $tenant->currentTenancy;
@endphp

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card lms-page-card">
                <div class="card-header lms-page-header">
                    <div class="lms-page-header__copy">
                        <a href="{{ route('council.tenants.index') }}" class="lms-page-header__back">
                            <i class="iconify" data-icon="bx:bx-chevron-left"></i>
                            Tenants
                        </a>
                        <div class="lms-page-header__identity">
                            <h5 class="lms-page-header__title">{{ $tenant->full_name }}</h5>
                            @if ($tenant->isCurrent())
                                <span class="lms-badge lms-badge--success"><span class="lms-badge__dot"></span>Current</span>
                            @else
                                <span class="lms-badge lms-badge--muted"><span class="lms-badge__dot"></span>Past</span>
                            @endif
                        </div>
                        <p class="lms-page-header__subtitle">{{ $tenant->mobile_number }}</p>
                    </div>
                </div>
                <div class="card-body">
                    @if ($current)
                        <div class="lms-occupancy-strip">
                            <div class="lms-occupancy-strip__identity">
                                <span class="lms-occupancy-strip__icon">
                                    <i class="iconify" data-icon="bx:bx-building-house"></i>
                                </span>
                                <div>
                                    <p class="lms-occupancy-strip__label">Current property</p>
                                    <p class="lms-occupancy-strip__title">{{ $current->property->name }}</p>
                                    <p class="lms-occupancy-strip__meta">
                                        {{ $current->locationLabel() }} · {{ $current->property->formattedAddress() }}
                                        · from {{ $current->started_on->format('d M Y') }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="lms-occupancy-strip lms-occupancy-strip--vacant">
                            <div class="lms-occupancy-strip__identity">
                                <span class="lms-occupancy-strip__icon">
                                    <i class="iconify" data-icon="bx:bx-home-alt"></i>
                                </span>
                                <div>
                                    <p class="lms-occupancy-strip__label">Current property</p>
                                    <p class="lms-occupancy-strip__title">No current property</p>
                                    <p class="lms-occupancy-strip__meta">This tenant has no active tenancy.</p>
                                </div>
                            </div>
                        </div>
                    @endif

                    <section class="lms-record-section">
                        <h6 class="lms-record-section__title">Tenancy history</h6>
                        @if ($tenant->tenancies->isNotEmpty())
                            <div class="table-responsive lms-table-shell">
                                <table class="table lms-data-table align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Property</th>
                                            <th>Location</th>
                                            <th>From</th>
                                            <th>To</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($tenant->tenancies as $tenancy)
                                            <tr>
                                                <td>
                                                    <span class="fw-semibold">{{ $tenancy->property->name }}</span>
                                                    <div class="small text-muted">{{ $tenancy->property->postcode }}</div>
                                                </td>
                                                <td>{{ $tenancy->locationLabel() }}</td>
                                                <td>{{ $tenancy->started_on->format('d M Y') }}</td>
                                                <td>{{ $tenancy->ended_on?->format('d M Y') ?? '—' }}</td>
                                                <td>
                                                    @if ($tenancy->isCurrent())
                                                        <span class="lms-badge lms-badge--success"><span class="lms-badge__dot"></span>{{ $tenancy->statusLabel() }}</span>
                                                    @else
                                                        <span class="lms-badge lms-badge--muted"><span class="lms-badge__dot"></span>{{ $tenancy->statusLabel() }}</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="text-muted mb-0">No tenancy records.</p>
                        @endif
                    </section>

                    <section class="lms-record-section mb-0">
                        <h6 class="lms-record-section__title">Documents</h6>
                        @include('backend::council.tenants.partials.documents', [
                            'documents' => $tenant->documents,
                            'tenant' => $tenant,
                        ])
                    </section>
                </div>
            </div>
        </div>
    </div>
@endsection
