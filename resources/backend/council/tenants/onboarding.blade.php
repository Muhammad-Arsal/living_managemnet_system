@extends('backend::council.layouts.app')

@section('title', 'Onboarding · '.$tenant->full_name)

@section('content')
    <div class="card lms-page-card lms-record">
        <div class="card-header lms-page-header">
            <a href="{{ route('council.tenants.show', $tenant) }}" class="lms-page-header__back">
                <i class="iconify" data-icon="bx:bx-chevron-left"></i>
                Tenant
            </a>
            <div class="lms-page-header__copy">
                <p class="lms-page-header__eyebrow">Read-only</p>
                <h5 class="lms-page-header__title">{{ $tenant->full_name }} onboarding</h5>
            </div>
            @include('backend::partials.onboarding-status-badge', ['tenant' => $tenant])
        </div>
        <div class="card-body">
            @if ($onboarding)
                <dl class="lms-facts mb-4">
                    <div>
                        <dt>Status</dt>
                        <dd>{{ $onboarding->status->label() }}</dd>
                    </div>
                    <div>
                        <dt>Progress</dt>
                        <dd>{{ $onboarding->progress_percent }}%</dd>
                    </div>
                    <div>
                        <dt>Started</dt>
                        <dd>{{ $onboarding->started_at?->format('d M Y H:i') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt>Completed</dt>
                        <dd>{{ $onboarding->completed_at?->format('d M Y H:i') ?? '—' }}</dd>
                    </div>
                </dl>
                <p class="text-muted">Risk assessment details are restricted. Completed PDFs remain available in the Documents section.</p>
            @else
                <p class="mb-0">Onboarding has not started for the current property assignment.</p>
            @endif

            @if ($history->isNotEmpty())
                <h6 class="mt-4">Onboarding history</h6>
                <ul>
                    @foreach ($history as $record)
                        <li>
                            {{ $record->tenancy?->property?->name ?? 'Property' }}
                            · {{ $record->status->label() }}
                            @if ($record->completed_at) · {{ $record->completed_at->format('d M Y') }} @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
@endsection
