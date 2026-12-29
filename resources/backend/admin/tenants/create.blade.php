@extends('backend::'.backend_panel().'.layouts.app')

@section('title', 'Create Tenant')

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card lms-page-card">
                <div class="card-header lms-page-header">
                    <div class="lms-page-header__copy">
                        <p class="lms-page-header__eyebrow">Occupancy</p>
                        <h5 class="lms-page-header__title">Create tenant</h5>
                        <p class="lms-page-header__subtitle">Add contact details, status, and optional documents. After saving, use Onboard to property to complete RH1–RH22 and allocate a placement.</p>
                    </div>
                </div>
                <div class="card-body">
                    <form action="{{ panel_route('tenants.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="property-form-section">
                            <h6 class="property-form-section__title">Basic information</h6>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="first_name" class="form-label">First name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('first_name') is-invalid @enderror" id="first_name" name="first_name" value="{{ old('first_name') }}">
                                    @error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="last_name" class="form-label">Last name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('last_name') is-invalid @enderror" id="last_name" name="last_name" value="{{ old('last_name') }}">
                                    @error('last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="mobile_number" class="form-label">Mobile number <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('mobile_number') is-invalid @enderror" id="mobile_number" name="mobile_number" value="{{ old('mobile_number') }}">
                                    @error('mobile_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}">
                                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="date_of_birth" class="form-label">Date of birth</label>
                                    <input type="date" class="form-control @error('date_of_birth') is-invalid @enderror" id="date_of_birth" name="date_of_birth" value="{{ old('date_of_birth') }}" max="{{ now()->subDay()->toDateString() }}">
                                    @error('date_of_birth')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="national_insurance_number" class="form-label">National Insurance number</label>
                                    <input type="text" class="form-control @error('national_insurance_number') is-invalid @enderror" id="national_insurance_number" name="national_insurance_number" value="{{ old('national_insurance_number') }}" placeholder="QQ 12 34 56 C" autocomplete="off">
                                    @error('national_insurance_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                @include('backend::admin.partials.tenant-status-field')
                            </div>
                        </div>
                        @include('backend::admin.partials.tenant-signature-field')
                        <div class="property-form-section">
                            <h6 class="property-form-section__title">Documents</h6>
                            @include('backend::admin.partials.documents-field')
                        </div>
                        <div class="property-form-actions">
                            <button type="submit" class="btn btn-primary lms-btn-add">Create Tenant</button>
                            <a href="{{ panel_route('tenants.index') }}" class="lms-filter-btn lms-filter-btn--ghost">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="{{ asset('js/backend/signature-pad.js') }}?v={{ filemtime(public_path('js/backend/signature-pad.js')) }}"></script>
@endsection
