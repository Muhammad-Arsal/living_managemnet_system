@extends('backend::'.backend_panel().'.layouts.app')

@section('title', 'Onboarding complete · '.$tenant->full_name)

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/admin/onboarding.css') }}?v={{ filemtime(public_path('css/admin/onboarding.css')) }}" />
@endsection

@section('content')
    <div class="card lms-page-card">
        <div class="card-header lms-page-header">
            <div class="lms-page-header__copy">
                <p class="lms-page-header__eyebrow">Tenant onboarding</p>
                <h5 class="lms-page-header__title">Onboarding complete</h5>
                <p class="lms-page-header__subtitle">{{ $tenant->full_name }} · {{ $onboarding->placementLabel() }}</p>
            </div>
            @include('backend::partials.onboarding-status-badge', ['status' => $onboarding->status])
        </div>
        <div class="card-body">
            <div class="alert alert-success" role="status">
                All applicable mandatory documents have been completed. The tenant is now allocated to {{ $onboarding->placementLabel() }}. Generated PDFs are available in the tenant Documents section.
            </div>
            <dl class="lms-facts mb-4">
                <div>
                    <dt>Started</dt>
                    <dd>{{ $onboarding->started_at?->format('d M Y H:i') ?? '—' }}</dd>
                </div>
                <div>
                    <dt>Completed</dt>
                    <dd>{{ $onboarding->completed_at?->format('d M Y H:i') ?? '—' }}</dd>
                </div>
                <div>
                    <dt>Completed by</dt>
                    <dd>{{ $onboarding->completed_by_name ?? '—' }}</dd>
                </div>
                <div>
                    <dt>Progress</dt>
                    <dd>{{ $onboarding->progress_percent }}%</dd>
                </div>
            </dl>

            <h6 class="property-form-section__title">Completed documents</h6>
            <div class="table-responsive lms-table-shell mb-4">
                <table class="table lms-data-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Document</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($onboarding->submissions as $submission)
                            <tr>
                                <td>{{ $submission->document_code }}</td>
                                <td>{{ $submission->document?->displayName() ?? $submission->template()?->label() }}</td>
                                <td>
                                    <span class="lms-badge {{ $submission->status->badgeClass() }}">
                                        <span class="lms-badge__dot"></span>{{ $submission->status->label() }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    @if ($submission->document)
                                        <a href="{{ panel_route('tenants.documents.view', [$tenant, $submission->document]) }}" class="lms-action-btn lms-action-btn--view" target="_blank" rel="noopener">View</a>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ panel_route('tenants.edit', ['tenant' => $tenant, 'tab' => 'documents']) }}" class="btn btn-primary">Open Documents</a>
                <a href="{{ panel_route('tenants.onboarding.show', ['tenant' => $tenant, 'step' => 1]) }}" class="lms-filter-btn lms-filter-btn--ghost">View Onboarding</a>
                <a href="{{ panel_route('tenants.show', $tenant) }}" class="lms-filter-btn lms-filter-btn--ghost">Back to tenant</a>
            </div>
        </div>
    </div>
@endsection
