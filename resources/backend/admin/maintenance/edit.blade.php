@extends('backend::'.backend_panel().'.layouts.app')

@section('title', 'Edit '.$job->reference)

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card lms-page-card">
                <div class="card-header lms-page-header">
                    <div class="lms-page-header__copy">
                        <a href="{{ panel_route('maintenance.show', [$property, $job]) }}" class="lms-page-header__back">
                            <i class="iconify" data-icon="bx:bx-chevron-left"></i>
                            {{ $job->reference }}
                        </a>
                        <p class="lms-page-header__eyebrow">Maintenance · {{ $property->name }}</p>
                        <h5 class="lms-page-header__title">Edit {{ $job->reference }}</h5>
                        <p class="lms-page-header__subtitle">Tick completed only when the work is finished. It then drops off the outstanding list.</p>
                    </div>
                </div>
                <div class="card-body">
                    <form action="{{ panel_route('maintenance.update', [$property, $job]) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        @include('backend::admin.maintenance.partials.job-fields')
                        <div class="property-form-actions">
                            <button type="submit" class="btn btn-primary lms-btn-add">Save changes</button>
                            <a href="{{ panel_route('maintenance.show', [$property, $job]) }}" class="lms-filter-btn lms-filter-btn--ghost">Cancel</a>
                        </div>
                    </form>

                    @if ($job->photos->isNotEmpty() || $job->quote)
                        <div class="property-form-section">
                            <h6 class="property-form-section__title">Saved files</h6>
                            @if ($job->photos->isNotEmpty())
                                <div class="row g-3 mb-3">
                                    @foreach ($job->photos as $photo)
                                        <div class="col-6 col-md-4 col-lg-3">
                                            <a href="{{ panel_route('maintenance.documents.inline', [$property, $job, $photo]) }}" target="_blank" rel="noopener">
                                                <img src="{{ panel_route('maintenance.documents.inline', [$property, $job, $photo]) }}" alt="{{ $photo->original_name }}" class="lms-maintenance-photo">
                                            </a>
                                            <form action="{{ panel_route('maintenance.documents.destroy', [$property, $job, $photo]) }}" method="POST" class="mt-2" data-confirm-title="Remove photo" data-confirm-body="Remove this photo from the job?" data-confirm-submit="Remove">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="lms-action-btn lms-action-btn--delete">
                                                    <i class="iconify" data-icon="bx:bx-trash"></i>
                                                    <span>Remove</span>
                                                </button>
                                            </form>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                            @if ($job->quote)
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <a href="{{ panel_route('maintenance.documents.download', [$property, $job, $job->quote]) }}" class="lms-action-btn lms-action-btn--view">
                                        <i class="iconify" data-icon="bx:bx-download"></i>
                                        <span>{{ $job->quote->original_name }}</span>
                                    </a>
                                    <form action="{{ panel_route('maintenance.documents.destroy', [$property, $job, $job->quote]) }}" method="POST" data-confirm-title="Remove quote" data-confirm-body="Remove the saved quote?" data-confirm-submit="Remove">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="lms-action-btn lms-action-btn--delete">
                                            <i class="iconify" data-icon="bx:bx-trash"></i>
                                            <span>Remove</span>
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
