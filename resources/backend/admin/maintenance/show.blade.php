@extends('backend::'.backend_panel().'.layouts.app')

@section('title', $job->reference)

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card lms-page-card">
                <div class="card-header lms-page-header">
                    <div class="lms-page-header__copy">
                        <a href="{{ panel_route('properties.edit', ['property' => $property, 'tab' => 'maintenance']) }}" class="lms-page-header__back">
                            <i class="iconify" data-icon="bx:bx-chevron-left"></i>
                            {{ $property->name }}
                        </a>
                        <p class="lms-page-header__eyebrow">Maintenance · {{ $job->reference }}</p>
                        <h5 class="lms-page-header__title">{{ \Illuminate\Support\Str::limit($job->description, 90) }}</h5>
                        <p class="lms-page-header__subtitle">{{ $property->formattedAddress() }} · Covered by {{ $property->maintenance_responsibility->label() }}</p>
                    </div>
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        @if ($job->isOutstanding())
                            <span class="lms-badge {{ $job->priority->badgeClass() }}"><span class="lms-badge__dot"></span>{{ $job->priority->label() }}</span>
                        @else
                            <span class="lms-badge lms-badge--success"><span class="lms-badge__dot"></span>Completed</span>
                        @endif
                        <a href="{{ panel_route('maintenance.edit', [$property, $job]) }}" class="btn btn-primary lms-btn-add">
                            <i class="iconify" data-icon="bx:bx-edit-alt"></i>
                            Edit
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="property-form-section">
                        <h6 class="property-form-section__title">The issue</h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <p class="text-muted small mb-1">Type</p>
                                <p class="mb-0">{{ $job->type->label() }}</p>
                            </div>
                            <div class="col-md-6">
                                <p class="text-muted small mb-1">Reported by</p>
                                <p class="mb-0">{{ $job->reportedBy?->full_name ?? 'Nobody — routine work' }}</p>
                            </div>
                            <div class="col-md-6">
                                <p class="text-muted small mb-1">When reported</p>
                                <p class="mb-0">{{ $job->reported_at->format('d M Y, H:i') }}</p>
                            </div>
                            <div class="col-md-6">
                                <p class="text-muted small mb-1">Recorded by</p>
                                <p class="mb-0">{{ $job->creator?->name ?? '—' }}</p>
                            </div>
                            <div class="col-12">
                                <p class="text-muted small mb-1">Description</p>
                                <p class="mb-0">{!! nl2br(e($job->description)) !!}</p>
                            </div>
                            @if ($job->office_notes)
                                <div class="col-12">
                                    <p class="text-muted small mb-1">Office notes</p>
                                    <p class="mb-0">{!! nl2br(e($job->office_notes)) !!}</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="property-form-section">
                        <h6 class="property-form-section__title">The job</h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <p class="text-muted small mb-1">Job date</p>
                                <p class="mb-0">{{ $job->job_on?->format('d M Y') ?? '—' }}</p>
                            </div>
                            <div class="col-md-6">
                                <p class="text-muted small mb-1">Supplier / contractor</p>
                                <p class="mb-0">{{ $job->contractor ?: '—' }}</p>
                            </div>
                            <div class="col-md-6">
                                <p class="text-muted small mb-1">Estimated cost</p>
                                <p class="mb-0">{{ $job->costLabel() }}</p>
                            </div>
                            <div class="col-md-6">
                                <p class="text-muted small mb-1">Staff owner</p>
                                <p class="mb-0">{{ $job->assigneeName() }}</p>
                            </div>
                            <div class="col-md-6">
                                <p class="text-muted small mb-1">Follow-up</p>
                                <p class="mb-0">{{ $job->follow_up_on?->format('d M Y') ?? '—' }}</p>
                            </div>
                            <div class="col-md-6">
                                <p class="text-muted small mb-1">Completed</p>
                                <p class="mb-0">{{ $job->completed_at?->format('d M Y, H:i') ?? 'Still open' }}</p>
                            </div>
                            @if ($job->access_details)
                                <div class="col-12">
                                    <p class="text-muted small mb-1">Access</p>
                                    <p class="mb-0">{!! nl2br(e($job->access_details)) !!}</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    @if ($job->photos->isNotEmpty() || $job->quote)
                        <div class="property-form-section">
                            <h6 class="property-form-section__title">Photos and quote</h6>
                            @if ($job->photos->isNotEmpty())
                                <div class="row g-3 mb-3">
                                    @foreach ($job->photos as $photo)
                                        <div class="col-6 col-md-4 col-lg-3">
                                            <a href="{{ panel_route('maintenance.documents.inline', [$property, $job, $photo]) }}" target="_blank" rel="noopener">
                                                <img src="{{ panel_route('maintenance.documents.inline', [$property, $job, $photo]) }}" alt="{{ $photo->original_name }}" class="lms-maintenance-photo">
                                            </a>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                            @if ($job->quote)
                                <a href="{{ panel_route('maintenance.documents.download', [$property, $job, $job->quote]) }}" class="lms-action-btn lms-action-btn--view">
                                    <i class="iconify" data-icon="bx:bx-download"></i>
                                    <span>{{ $job->quote->original_name }}</span>
                                </a>
                            @endif
                        </div>
                    @endif

                    <div class="property-form-actions">
                        <form action="{{ panel_route('maintenance.destroy', [$property, $job]) }}" method="POST" data-confirm-title="Remove job" data-confirm-body="Remove {{ $job->reference }} from this property? The audit log keeps a record." data-confirm-submit="Remove">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="lms-action-btn lms-action-btn--delete">
                                <i class="iconify" data-icon="bx:bx-trash"></i>
                                <span>Remove job</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
