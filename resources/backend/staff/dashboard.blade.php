@extends('backend::staff.layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="lms-dash-intro">
        <h4 class="fw-bold mb-1">Welcome, {{ Auth::guard('staff')->user()->name }}</h4>
        <p class="text-muted mb-0">Your support tickets.</p>
    </div>

    <div class="lms-stat-grid">
        @include('backend::partials.stat-card', [
            'href' => route('staff.tickets.index', ['status' => 'open']),
            'icon' => 'bx:bx-headphone',
            'label' => 'Open tickets',
            'value' => $summary['openTickets'],
            'meta' => 'Still open',
        ])
        @include('backend::partials.stat-card', [
            'href' => route('staff.tickets.index', ['status' => 'closed']),
            'icon' => 'bx:bx-check-circle',
            'label' => 'Closed tickets',
            'value' => $summary['closedTickets'],
            'meta' => 'Finished',
        ])
        @include('backend::partials.stat-card', [
            'href' => route('staff.tickets.index'),
            'icon' => 'bx:bx-list-ul',
            'label' => 'All tickets',
            'value' => $summary['tickets'],
            'meta' => 'Tickets you are on',
        ])
    </div>

    <div class="card lms-page-card">
        <div class="card-header lms-page-header">
            <div class="lms-page-header__copy">
                <p class="lms-page-header__eyebrow">Tickets</p>
                <h5 class="lms-page-header__title">Latest tickets</h5>
            </div>
            <a href="{{ route('staff.tickets.index') }}" class="lms-page-header__back">View all</a>
        </div>
        <div class="card-body">
            @if ($summary['recentTickets']->isEmpty())
                <p class="text-muted mb-0">No tickets yet.</p>
            @else
                <div class="lms-dash-list">
                    @foreach ($summary['recentTickets'] as $ticket)
                        <a href="{{ route('staff.tickets.show', $ticket) }}" class="lms-dash-list__item">
                            <span class="lms-dash-list__title">{{ $ticket->subject }}</span>
                            <span class="lms-dash-list__meta">{{ $ticket->reference }} · {{ $ticket->status->label() }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
