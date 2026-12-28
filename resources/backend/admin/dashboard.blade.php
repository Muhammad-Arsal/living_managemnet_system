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
            'meta' => $summary['currentTenants'].' current · '.$summary['lookingTenants'].' looking · '.$summary['pastTenants'].' past',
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
            'meta' => 'Outstanding company support work',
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

    @include('backend::partials.dashboard-support-visits', ['summary' => $summary, 'panel' => 'admin'])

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
                                                <a href="{{ route('admin.tenants.show', $tenant) }}">{{ $tenant->full_name }}</a>
                                            </td>
                                            <td>{{ $tenant->mobile_number }}</td>
                                            <td>
                                                @include('backend::partials.tenant-status-badge', ['tenant' => $tenant])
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
