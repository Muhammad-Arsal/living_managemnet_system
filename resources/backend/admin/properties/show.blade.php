@extends('backend::'.backend_panel().'.layouts.app')

@section('title', $property->name)

@php
    $current = $property->currentTenancy;
@endphp

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card lms-page-card lms-record">
                <div class="card-header lms-page-header lms-record__header">
                    <a href="{{ panel_route('properties.index') }}" class="lms-page-header__back">
                        <i class="iconify" data-icon="bx:bx-chevron-left"></i>
                        Properties
                    </a>
                    <div class="lms-record__identity">
                        <div class="lms-record__person">
                            @if ($property->coverImage)
                                <img src="{{ $property->coverImage->url }}" alt="{{ $property->name }}" class="lms-person__avatar property-index-thumb lms-record__avatar">
                            @else
                                <span class="lms-person__initials lms-record__avatar"><i class="iconify" data-icon="bx:bx-home"></i></span>
                            @endif
                            <div class="lms-record__who">
                                <p class="lms-page-header__eyebrow mb-1">Portfolio · {{ $property->rental_mode->label() }}</p>
                                <h5 class="lms-page-header__title">{{ $property->name }}</h5>
                                <p class="lms-page-header__subtitle">{{ $property->formattedAddress() }}</p>
                            </div>
                        </div>
                        @if ($property->isPartiallyOccupied())
                            <span class="lms-badge lms-badge--warning"><span class="lms-badge__dot"></span>{{ $property->occupancySummary() }}</span>
                        @elseif ($property->isOccupied())
                            <span class="lms-badge lms-badge--success"><span class="lms-badge__dot"></span>{{ $property->isPerRoom() ? 'Fully occupied' : 'Occupied' }}</span>
                        @else
                            <span class="lms-badge lms-badge--muted"><span class="lms-badge__dot"></span>Vacant</span>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <dl class="lms-facts mb-4">
                        <div>
                            <dt>Property type</dt>
                            <dd>{{ $property->propertyType?->name ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt>Rental mode</dt>
                            <dd>{{ $property->rental_mode->label() }}</dd>
                        </div>
                        <div>
                            <dt>Occupancy</dt>
                            <dd>{{ $property->occupancySummary() }}</dd>
                        </div>
                        <div>
                            <dt>Maintenance covered by</dt>
                            <dd>{{ $property->maintenance_responsibility->label() }}</dd>
                        </div>
                        <div>
                            <dt>Postcode</dt>
                            <dd>{{ $property->postcode }}</dd>
                        </div>
                        <div>
                            <dt>City / town</dt>
                            <dd>{{ $property->city }}</dd>
                        </div>
                    </dl>

                    <section class="lms-record__section">
                        <div class="lms-record__section-head">
                            <h6>Current occupancy</h6>
                            <span>{{ $property->isPerRoom() ? $property->occupiedRoomCount().'/'.$property->roomCount() : ($current ? '1' : '0') }}</span>
                        </div>
                        @if ($property->isPerRoom())
                            @if ($property->rooms->isNotEmpty())
                                <div class="table-responsive lms-table-shell">
                                    <table class="table table-hover lms-data-table align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th>Room</th>
                                                <th>Tenant</th>
                                                <th class="d-none d-md-table-cell">Started</th>
                                                <th class="text-end">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($property->rooms as $room)
                                                @php $tenancy = $room->currentTenancy; @endphp
                                                <tr>
                                                    <td>{{ $room->name }}</td>
                                                    <td>
                                                        @if ($tenancy?->tenant)
                                                            <div class="lms-person">
                                                                <span class="lms-person__initials">{{ $tenancy->tenant->initials }}</span>
                                                                <div class="lms-person__meta">
                                                                    <span class="lms-person__name">{{ $tenancy->tenant->full_name }}</span>
                                                                    <span class="lms-person__email">{{ $tenancy->tenant->email }}</span>
                                                                </div>
                                                            </div>
                                                        @elseif ($room->pendingOnboarding)
                                                            <span class="lms-badge lms-badge--warning"><span class="lms-badge__dot"></span>Onboarding</span>
                                                        @else
                                                            <span class="lms-badge lms-badge--muted"><span class="lms-badge__dot"></span>Vacant</span>
                                                        @endif
                                                    </td>
                                                    <td class="d-none d-md-table-cell">{{ $tenancy?->started_on?->format('d M Y') ?? '—' }}</td>
                                                    <td class="text-end">
                                                        @if ($tenancy?->tenant)
                                                            <a href="{{ panel_route('tenants.show', $tenancy->tenant) }}" class="lms-action-btn lms-action-btn--view" title="View">
                                                                <i class="iconify" data-icon="bx:bx-show"></i>
                                                                <span>View</span>
                                                            </a>
                                                        @elseif ($room->pendingOnboarding)
                                                            <a href="{{ panel_route('tenants.onboarding.show', ['tenant' => $room->pendingOnboarding->tenant_id, 'step' => $room->pendingOnboarding->current_step]) }}" class="lms-action-btn lms-action-btn--edit" title="Continue Onboarding">
                                                                <i class="iconify" data-icon="bx:bx-play-circle"></i>
                                                                <span>Continue Onboarding</span>
                                                            </a>
                                                        @else
                                                            <a href="{{ panel_route('properties.edit', ['property' => $property, 'tab' => 'rooms']) }}#room-{{ $room->id }}" class="lms-action-btn lms-action-btn--edit" title="Onboard tenant">
                                                                <i class="iconify" data-icon="bx:bx-user-plus"></i>
                                                                <span>Onboard tenant</span>
                                                            </a>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="lms-record-empty">
                                    <span class="lms-record-empty__icon"><i class="iconify" data-icon="bx:bx-door-open"></i></span>
                                    <div>
                                        <p class="lms-record-empty__title">No rooms recorded</p>
                                        <p class="lms-record-empty__text">This property has no rooms on file.</p>
                                    </div>
                                </div>
                            @endif
                        @elseif ($current?->tenant)
                            <div class="lms-occupancy-strip">
                                <div class="lms-occupancy-strip__identity">
                                    <span class="lms-occupancy-strip__icon"><i class="iconify" data-icon="bx:bx-user"></i></span>
                                    <div>
                                        <p class="lms-occupancy-strip__label">Current tenant</p>
                                        <p class="lms-occupancy-strip__title">{{ $current->tenant->full_name }}</p>
                                        <p class="lms-occupancy-strip__meta">{{ $current->tenant->email }} · started {{ $current->started_on->format('d M Y') }}</p>
                                    </div>
                                </div>
                                <a href="{{ panel_route('tenants.show', $current->tenant) }}" class="lms-filter-btn lms-filter-btn--ghost">View tenant</a>
                            </div>
                            <dl class="lms-facts mt-3">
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
                            </dl>
                        @elseif ($property->pendingOnboarding)
                            <div class="lms-occupancy-strip lms-occupancy-strip--vacant">
                                <div class="lms-occupancy-strip__identity">
                                    <span class="lms-occupancy-strip__icon"><i class="iconify" data-icon="bx:bx-id-card"></i></span>
                                    <div>
                                        <p class="lms-occupancy-strip__label">Onboarding in progress</p>
                                        <p class="lms-occupancy-strip__title">{{ $property->pendingOnboarding->tenant?->full_name ?? 'Tenant' }}</p>
                                        <p class="lms-occupancy-strip__meta">RH1–RH22 is underway. The tenant is allocated when onboarding is submitted.</p>
                                    </div>
                                </div>
                                <a href="{{ panel_route('tenants.onboarding.show', ['tenant' => $property->pendingOnboarding->tenant_id, 'step' => $property->pendingOnboarding->current_step]) }}" class="btn btn-primary">Continue Onboarding</a>
                            </div>
                        @else
                            <div class="lms-record-empty">
                                <span class="lms-record-empty__icon"><i class="iconify" data-icon="bx:bx-home-alt"></i></span>
                                <div>
                                    <p class="lms-record-empty__title">Vacant</p>
                                    <p class="lms-record-empty__text">No one is currently living at this property.</p>
                                    <a href="{{ panel_route('properties.edit', ['property' => $property, 'tab' => 'current']) }}" class="btn btn-primary mt-2">Onboard tenant</a>
                                </div>
                            </div>
                        @endif
                    </section>

                    <section class="lms-record__section">
                        <div class="lms-record__section-head">
                            <h6>Tenancy history</h6>
                            <span>{{ $property->tenancies->count() }}</span>
                        </div>
                        @if ($property->tenancies->isNotEmpty())
                            <ol class="lms-stays">
                                @foreach ($property->tenancies as $tenancy)
                                    <li class="lms-stay @if ($tenancy->isCurrent()) lms-stay--current @endif">
                                        <span class="lms-stay__mark" aria-hidden="true"></span>
                                        <div class="lms-stay__place">
                                            <p class="lms-stay__name">{{ $tenancy->tenant?->full_name ?? 'Tenant removed' }}</p>
                                            <p class="lms-stay__meta">{{ $tenancy->locationLabel() }}</p>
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
                                    <p class="lms-record-empty__text">Nothing has been recorded for this property yet.</p>
                                </div>
                            </div>
                        @endif
                    </section>

                    <section class="lms-record__section">
                        <div class="lms-record__section-head">
                            <h6>Images</h6>
                            <span>{{ $property->images->count() }}</span>
                        </div>
                        @if ($property->images->isNotEmpty())
                            <div class="row g-3">
                                @foreach ($property->images as $image)
                                    <div class="col-6 col-md-4 col-lg-3">
                                        <a href="{{ $image->url }}" target="_blank" rel="noopener" class="d-block">
                                            <img src="{{ $image->url }}" alt="{{ $image->original_name }}" class="lms-maintenance-photo">
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="lms-record-empty">
                                <span class="lms-record-empty__icon"><i class="iconify" data-icon="bx:bx-image"></i></span>
                                <div>
                                    <p class="lms-record-empty__title">No images</p>
                                    <p class="lms-record-empty__text">No photos have been uploaded for this property.</p>
                                </div>
                            </div>
                        @endif
                    </section>

                    <section class="lms-record__section">
                        <div class="lms-record__section-head">
                            <h6>Maintenance</h6>
                            <span>{{ $outstandingMaintenance }} open</span>
                        </div>
                        @if ($maintenanceJobs->count() > 0)
                            <div class="table-responsive lms-table-shell">
                                <table class="table table-hover lms-data-table align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Reference</th>
                                            <th>Date</th>
                                            <th class="d-none d-md-table-cell">Type</th>
                                            <th>Description</th>
                                            <th>Status</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($maintenanceJobs as $job)
                                            <tr>
                                                <td>{{ $job->reference }}</td>
                                                <td>{{ $job->reported_at->format('d M Y') }}</td>
                                                <td class="d-none d-md-table-cell">{{ $job->type->label() }}</td>
                                                <td>{{ \Illuminate\Support\Str::limit($job->description, 80) }}</td>
                                                <td>
                                                    @if ($job->isOutstanding())
                                                        <span class="lms-badge lms-badge--warning"><span class="lms-badge__dot"></span>Open</span>
                                                    @else
                                                        <span class="lms-badge lms-badge--success"><span class="lms-badge__dot"></span>Done</span>
                                                    @endif
                                                </td>
                                                <td class="text-end">
                                                    <a href="{{ panel_route('maintenance.show', [$property, $job]) }}" class="lms-action-btn lms-action-btn--view">
                                                        <i class="iconify" data-icon="bx:bx-show"></i>
                                                        <span>View</span>
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="mt-3">{{ $maintenanceJobs->links() }}</div>
                        @else
                            <div class="lms-record-empty">
                                <span class="lms-record-empty__icon"><i class="iconify" data-icon="bx:bx-wrench"></i></span>
                                <div>
                                    <p class="lms-record-empty__title">No maintenance logged</p>
                                    <p class="lms-record-empty__text">Nothing has been recorded for this property yet.</p>
                                </div>
                            </div>
                        @endif
                    </section>

                    <section class="lms-record__section">
                        <div class="lms-record__section-head">
                            <h6>Documents</h6>
                            <span>{{ $property->documents->count() }}</span>
                        </div>
                        @include('backend::admin.partials.documents-list-readonly', [
                            'documents' => $property->documents,
                            'viewRouteName' => backend_panel().'.properties.documents.view',
                            'downloadRouteName' => backend_panel().'.properties.documents.download',
                            'parent' => $property,
                        ])
                    </section>

                    @include('backend::partials.record-edit-footer', [
                        'editUrl' => panel_route('properties.edit', $property),
                    ])
                </div>
            </div>
        </div>
    </div>
@endsection
