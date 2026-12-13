@extends('backend::'.backend_panel().'.layouts.app')

@section('title', 'Add maintenance job')

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card lms-page-card">
                <div class="card-header lms-page-header">
                    <div class="lms-page-header__copy">
                        <a href="{{ panel_route('maintenance.index') }}" class="lms-page-header__back">
                            <i class="iconify" data-icon="bx:bx-chevron-left"></i>
                            Outstanding jobs
                        </a>
                        <p class="lms-page-header__eyebrow">Maintenance</p>
                        <h5 class="lms-page-header__title">Add job</h5>
                        <p class="lms-page-header__subtitle">Choose the property this repair belongs to.</p>
                    </div>
                </div>
                <div class="card-body">
                    @if ($properties->isEmpty())
                        <p class="text-muted mb-3">Add a property before logging a job.</p>
                        <a href="{{ panel_route('properties.create') }}" class="btn btn-primary lms-btn-add">Add property</a>
                    @else
                        <form method="GET" action="{{ panel_route('maintenance.start') }}">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="property" class="form-label">Property</label>
                                    <select name="property" id="property" class="form-select" required>
                                        <option value="">Choose a property</option>
                                        @foreach ($properties as $property)
                                            <option value="{{ $property->id }}">{{ $property->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="property-form-actions">
                                <button type="submit" class="btn btn-primary lms-btn-add">Continue</button>
                                <a href="{{ panel_route('maintenance.index') }}" class="lms-filter-btn lms-filter-btn--ghost">Cancel</a>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
