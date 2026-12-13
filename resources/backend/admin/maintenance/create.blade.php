@extends('backend::'.backend_panel().'.layouts.app')

@section('title', 'Add maintenance job')

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card lms-page-card">
                <div class="card-header lms-page-header">
                    <div class="lms-page-header__copy">
                        @if ($chooseProperty)
                            <a href="{{ panel_route('maintenance.index') }}" class="lms-page-header__back">
                                <i class="iconify" data-icon="bx:bx-chevron-left"></i>
                                Outstanding jobs
                            </a>
                            <p class="lms-page-header__eyebrow">Maintenance</p>
                            <h5 class="lms-page-header__title">Add job</h5>
                            <p class="lms-page-header__subtitle">Write the issue and choose the property it belongs to.</p>
                        @else
                            <a href="{{ panel_route('properties.edit', ['property' => $property, 'tab' => 'maintenance']) }}" class="lms-page-header__back">
                                <i class="iconify" data-icon="bx:bx-chevron-left"></i>
                                {{ $property->name }}
                            </a>
                            <p class="lms-page-header__eyebrow">Maintenance</p>
                            <h5 class="lms-page-header__title">Add job</h5>
                            <p class="lms-page-header__subtitle">{{ $property->formattedAddress() }} · Covered by {{ $property->maintenance_responsibility->label() }}</p>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    @if ($chooseProperty && $properties->isEmpty())
                        <p class="text-muted mb-3">Add a property before logging a job.</p>
                        <a href="{{ panel_route('properties.create') }}" class="btn btn-primary lms-btn-add">Add property</a>
                    @else
                        <form id="maintenance-job-form" action="{{ $chooseProperty ? panel_route('maintenance.record') : panel_route('maintenance.store', $property) }}" method="POST" enctype="multipart/form-data" @if ($chooseProperty) data-reporters='@json($reportersByProperty)' @endif>
                            @csrf
                            @if ($chooseProperty)
                                <div class="property-form-section">
                                    <h6 class="property-form-section__title">Property</h6>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="property_id" class="form-label">Property <span class="text-danger">*</span></label>
                                            <select name="property_id" id="property_id" class="form-select @error('property_id') is-invalid @enderror" data-search-select data-search-placeholder="Search properties">
                                                <option value="">Choose a property</option>
                                                @foreach ($properties as $option)
                                                    <option value="{{ $option->id }}" data-cover="{{ $option->maintenance_responsibility->label() }}" data-detail="{{ $option->formattedAddress() }}" @selected((string) old('property_id', $property?->id) === (string) $option->id)>{{ $option->name }}</option>
                                                @endforeach
                                            </select>
                                            @error('property_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                        </div>
                                    </div>
                                </div>
                            @endif
                            @include('backend::admin.maintenance.partials.job-fields')
                            <div class="property-form-actions">
                                <button type="submit" class="btn btn-primary lms-btn-add">Save job</button>
                                <a href="{{ $chooseProperty ? panel_route('maintenance.index') : panel_route('properties.edit', ['property' => $property, 'tab' => 'maintenance']) }}" class="lms-filter-btn lms-filter-btn--ghost">Cancel</a>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@if ($chooseProperty)
    @section('scripts')
        <script src="{{ asset('js/backend/search-select.js') }}?v={{ filemtime(public_path('js/backend/search-select.js')) }}"></script>
        <script>
            (function () {
                var select = document.getElementById('property_id');
                var reported = document.getElementById('reported_by_tenant_id');
                var cover = document.getElementById('maintenance-cover');
                var form = document.getElementById('maintenance-job-form');

                if (!select || !reported || !form) {
                    return;
                }

                var reporters = {};

                try {
                    reporters = JSON.parse(form.getAttribute('data-reporters') || '{}');
                } catch (error) {
                    reporters = {};
                }

                select.addEventListener('change', function () {
                    var people = reporters[select.value] || [];
                    var keep = reported.value;
                    reported.innerHTML = '';

                    var blank = document.createElement('option');
                    blank.value = '';
                    blank.textContent = 'Nobody — routine work';
                    reported.appendChild(blank);

                    people.forEach(function (person) {
                        var option = document.createElement('option');
                        option.value = String(person.id);
                        option.textContent = person.name;
                        if (String(person.id) === String(keep)) {
                            option.selected = true;
                        }
                        reported.appendChild(option);
                    });

                    var chosen = select.options[select.selectedIndex];
                    var who = chosen ? chosen.getAttribute('data-cover') : '';

                    if (cover) {
                        cover.textContent = who
                            ? 'Repairs here are covered by ' + who + '.'
                            : 'Choose a property to see who covers these repairs.';
                    }
                });
            })();
        </script>
    @endsection
@endif
