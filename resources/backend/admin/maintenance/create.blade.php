@extends('backend::'.backend_panel().'.layouts.app')

@section('title', 'Add maintenance job')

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
                        <p class="lms-page-header__eyebrow">Maintenance</p>
                        <h5 class="lms-page-header__title">Add job</h5>
                        <p class="lms-page-header__subtitle">{{ $property->formattedAddress() }} · Covered by {{ $property->maintenance_responsibility->label() }}</p>
                    </div>
                </div>
                <div class="card-body">
                    <form action="{{ panel_route('maintenance.store', $property) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @include('backend::admin.maintenance.partials.job-fields')
                        <div class="property-form-actions">
                            <button type="submit" class="btn btn-primary lms-btn-add">Save job</button>
                            <a href="{{ panel_route('properties.edit', ['property' => $property, 'tab' => 'maintenance']) }}" class="lms-filter-btn lms-filter-btn--ghost">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
