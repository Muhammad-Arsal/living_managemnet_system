@extends('backend::council.layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="lms-dash-intro">
        <h4 class="fw-bold mb-1">Welcome, {{ Auth::guard('council')->user()->name }}</h4>
        <p class="text-muted mb-0">Read-only overview of tenants, their documents, and your tickets.</p>
    </div>

    <div class="lms-stat-grid">
        @include('backend::partials.stat-card', [
            'href' => route('council.tenants.index'),
            'icon' => 'bx:bx-user-circle',
            'label' => 'Tenants',
            'value' => $summary['tenants'],
            'meta' => 'All tenant records',
        ])
        @include('backend::partials.stat-card', [
            'href' => route('council.tenants.index'),
            'icon' => 'bx:bx-home',
            'label' => 'Current',
            'value' => $summary['currentTenants'],
            'meta' => 'With an active tenancy',
        ])
        @include('backend::partials.stat-card', [
            'href' => route('council.tenants.index'),
            'icon' => 'bx:bx-history',
            'label' => 'Past',
            'value' => $summary['pastTenants'],
            'meta' => 'No active tenancy',
        ])
        @include('backend::partials.stat-card', [
            'href' => route('council.tenants.index'),
            'icon' => 'bx:bx-file',
            'label' => 'Documents',
            'value' => $summary['documents'],
            'meta' => 'Files on tenant records',
        ])
        @include('backend::partials.stat-card', [
            'href' => route('council.tickets.index', ['status' => 'open']),
            'icon' => 'bx:bx-headphone',
            'label' => 'Open tickets',
            'value' => $summary['openTickets'],
            'meta' => 'Waiting on a reply',
        ])
        @include('backend::partials.stat-card', [
            'href' => route('council.tickets.index', ['status' => 'closed']),
            'icon' => 'bx:bx-check-circle',
            'label' => 'Closed tickets',
            'value' => $summary['closedTickets'],
            'meta' => 'Your closed tickets',
        ])
    </div>

    <div class="card lms-page-card">
        <div class="card-header lms-page-header">
            <div class="lms-page-header__copy">
                <p class="lms-page-header__eyebrow">Tenants</p>
                <h5 class="lms-page-header__title">Latest tenants</h5>
            </div>
            <a href="{{ route('council.tenants.index') }}" class="lms-page-header__back">View all</a>
        </div>
        <div class="card-body">
            @if ($summary['recentTenants']->isEmpty())
                <p class="text-muted mb-0">No tenants yet.</p>
            @else
                <div class="table-responsive lms-table-shell">
                    <table class="table table-hover lms-data-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Tenant Name</th>
                                <th>Mobile Number</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($summary['recentTenants'] as $tenant)
                                <tr>
                                    <td>{{ $tenant->full_name }}</td>
                                    <td>{{ $tenant->mobile_number }}</td>
                                    <td>
                                        @if ($tenant->isCurrent())
                                            <span class="lms-badge lms-badge--success"><span class="lms-badge__dot"></span>Current</span>
                                        @else
                                            <span class="lms-badge lms-badge--muted"><span class="lms-badge__dot"></span>Past</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('council.tenants.show', $tenant) }}" class="lms-page-header__back">View Details</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
