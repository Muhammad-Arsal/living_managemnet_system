@extends('backend::admin.layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="lms-dash-intro">
        <h4 class="fw-bold mb-1">Welcome, {{ Auth::guard('admin')->user()->name }}</h4>
        <p class="text-muted mb-0">Live counts across tenants, properties, people, and tickets.</p>
    </div>

    <div class="lms-stat-grid">
        @include('backend::partials.stat-card', [
            'href' => route('admin.tenants.index'),
            'icon' => 'bx:bx-user-circle',
            'label' => 'Tenants',
            'value' => $summary['tenants'],
            'meta' => $summary['currentTenants'].' current · '.$summary['pastTenants'].' past',
        ])
        @include('backend::partials.stat-card', [
            'href' => route('admin.properties.index'),
            'icon' => 'bx:bx-building-house',
            'label' => 'Properties',
            'value' => $summary['properties'],
            'meta' => $summary['occupiedProperties'].' occupied · '.$summary['vacantProperties'].' vacant',
        ])
        @include('backend::partials.stat-card', [
            'href' => route('admin.staff.index'),
            'icon' => 'bx:bx-user',
            'label' => 'Staff',
            'value' => $summary['staff'],
            'meta' => 'Accounts that can sign in',
        ])
        @include('backend::partials.stat-card', [
            'href' => route('admin.council.index'),
            'icon' => 'bx:bx-group',
            'label' => 'Council',
            'value' => $summary['councils'],
            'meta' => 'Council accounts',
        ])
        @include('backend::partials.stat-card', [
            'href' => route('admin.referrals.people.index'),
            'icon' => 'bx:bx-share-alt',
            'label' => 'Waiting referrals',
            'value' => $summary['waitingReferrals'],
            'meta' => 'People waiting to be housed',
        ])
        @include('backend::partials.stat-card', [
            'href' => route('admin.maintenance.index', ['status' => 'outstanding']),
            'icon' => 'bx:bx-wrench',
            'label' => 'Outstanding maintenance',
            'value' => $summary['outstandingMaintenance'],
            'meta' => 'Jobs not yet completed',
        ])
        @include('backend::partials.stat-card', [
            'href' => route('admin.support-visits.index'),
            'icon' => 'bx:bx-walk',
            'label' => 'Support visits due',
            'value' => $summary['dueSupportVisits'],
            'meta' => 'Tenants still needing visits this week',
        ])
        @include('backend::partials.stat-card', [
            'href' => route('admin.tickets.index', ['status' => 'open']),
            'icon' => 'bx:bx-headphone',
            'label' => 'Open tickets',
            'value' => $summary['openTickets'],
            'meta' => $summary['closedTickets'].' closed',
        ])
        @include('backend::partials.stat-card', [
            'href' => route('admin.settings.admins.index'),
            'icon' => 'bx:bx-shield',
            'label' => 'Admins',
            'value' => $summary['admins'],
            'meta' => 'Admin accounts',
        ])
    </div>

    <div class="row g-4 mb-4">
        <div class="col-12">
            <div class="card lms-page-card">
                <div class="card-header lms-page-header">
                    <div class="lms-page-header__copy">
                        <p class="lms-page-header__eyebrow">Support sessions</p>
                        <h5 class="lms-page-header__title">Visits due this week</h5>
                    </div>
                    <a href="{{ route('admin.support-visits.index') }}" class="lms-page-header__back">View all</a>
                </div>
                <div class="card-body">
                    @if ($summary['dueSupportVisitTenancies']->isEmpty())
                        <p class="text-muted mb-0">No outstanding support visits this week.</p>
                    @else
                        <div class="table-responsive lms-table-shell">
                            <table class="table table-hover lms-data-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Tenant</th>
                                        <th>Property</th>
                                        <th>Progress</th>
                                        <th class="text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($summary['dueSupportVisitTenancies'] as $tenancy)
                                        <tr>
                                            <td>
                                                <a href="{{ route('admin.tenants.edit', $tenancy->tenant) }}">{{ $tenancy->tenant?->full_name }}</a>
                                            </td>
                                            <td>
                                                <div>{{ $tenancy->property?->name }}</div>
                                                <div class="text-muted small">{{ $tenancy->locationLabel() }}</div>
                                            </td>
                                            <td>{{ $tenancy->visits_completed_this_week }}/{{ $tenancy->visits_per_week }} this week</td>
                                            <td class="text-end">
                                                <form action="{{ route('admin.support-visits.store', $tenancy) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-primary">Mark visited</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card lms-page-card h-100">
                <div class="card-header lms-page-header">
                    <div class="lms-page-header__copy">
                        <p class="lms-page-header__eyebrow">Tenants</p>
                        <h5 class="lms-page-header__title">Latest tenants</h5>
                    </div>
                    <a href="{{ route('admin.tenants.index') }}" class="lms-page-header__back">View all</a>
                </div>
                <div class="card-body">
                    @if ($summary['recentTenants']->isEmpty())
                        <p class="text-muted mb-0">No tenants yet.</p>
                    @else
                        <div class="table-responsive lms-table-shell">
                            <table class="table table-hover lms-data-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Tenant</th>
                                        <th>Mobile</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($summary['recentTenants'] as $tenant)
                                        <tr>
                                            <td>
                                                <a href="{{ route('admin.tenants.edit', $tenant) }}">{{ $tenant->full_name }}</a>
                                            </td>
                                            <td>{{ $tenant->mobile_number }}</td>
                                            <td>
                                                @if ($tenant->isCurrent())
                                                    <span class="lms-badge lms-badge--success"><span class="lms-badge__dot"></span>Current</span>
                                                @else
                                                    <span class="lms-badge lms-badge--muted"><span class="lms-badge__dot"></span>Past</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card lms-page-card h-100">
                <div class="card-header lms-page-header">
                    <div class="lms-page-header__copy">
                        <p class="lms-page-header__eyebrow">Tickets</p>
                        <h5 class="lms-page-header__title">Latest tickets</h5>
                    </div>
                    <a href="{{ route('admin.tickets.index') }}" class="lms-page-header__back">View all</a>
                </div>
                <div class="card-body">
                    @if ($summary['recentTickets']->isEmpty())
                        <p class="text-muted mb-0">No tickets yet.</p>
                    @else
                        <div class="lms-dash-list">
                            @foreach ($summary['recentTickets'] as $ticket)
                                <a href="{{ route('admin.tickets.show', $ticket) }}" class="lms-dash-list__item">
                                    <span class="lms-dash-list__title">{{ $ticket->subject }}</span>
                                    <span class="lms-dash-list__meta">{{ $ticket->reference }} · {{ $ticket->status->label() }}</span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
