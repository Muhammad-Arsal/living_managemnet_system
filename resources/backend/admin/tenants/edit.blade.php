@extends('backend::'.backend_panel().'.layouts.app')

@section('title', 'Edit Tenant')

@php
    $activeTab = request('tab', 'overview');
    if ($errors->has('property_id') || $errors->has('room_id') || $errors->has('tenant_id') || $errors->has('started_on') || $errors->has('ended_on') || $errors->has('visits_per_week') || $errors->has('housing_checks_per_week') || $errors->has('support_staff_id')) {
        $activeTab = 'current';
    }
    if ($errors->has('documents') || $errors->has('documents.*')) {
        $activeTab = 'documents';
    }
    $current = $tenant->currentTenancy;
@endphp

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card lms-page-card">
                <div class="card-header lms-page-header">
                    <div class="lms-page-header__copy">
                        <p class="lms-page-header__eyebrow">Occupancy</p>
                        <h5 class="lms-page-header__title">{{ $tenant->full_name }}</h5>
                        <p class="lms-page-header__subtitle">{{ $tenant->email }}</p>
                    </div>
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        @include('backend::partials.tenant-status-badge', ['tenant' => $tenant])
                        @include('backend::partials.onboarding-status-badge', ['tenant' => $tenant])
                    </div>
                </div>
                <div class="card-body">
                    @if ($current)
                        <div class="lms-occupancy-strip">
                            <div class="lms-occupancy-strip__identity">
                                <span class="lms-occupancy-strip__icon">
                                    <i class="iconify" data-icon="bx:bx-building-house"></i>
                                </span>
                                <div>
                                    <p class="lms-occupancy-strip__label">Current property</p>
                                    <p class="lms-occupancy-strip__title">{{ $current->property->name }}</p>
                                    <p class="lms-occupancy-strip__meta">
                                        {{ $current->locationLabel() }} · {{ $current->property->postcode }} · started {{ $current->started_on->format('d M Y') }}
                                    </p>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="{{ panel_route('properties.show', $current->property) }}" class="lms-filter-btn lms-filter-btn--ghost">View property</a>
                                <a href="{{ panel_route('tenants.edit', ['tenant' => $tenant, 'tab' => 'current']) }}" class="btn btn-primary lms-btn-add">Manage occupancy</a>
                            </div>
                        </div>
                    @elseif ($tenant->currentOnboarding()?->placementProperty())
                        <div class="lms-occupancy-strip lms-occupancy-strip--vacant">
                            <div class="lms-occupancy-strip__identity">
                                <span class="lms-occupancy-strip__icon">
                                    <i class="iconify" data-icon="bx:bx-building-house"></i>
                                </span>
                                <div>
                                    <p class="lms-occupancy-strip__label">Onboarding in progress</p>
                                    <p class="lms-occupancy-strip__title">{{ $tenant->currentOnboarding()->placementLabel() }}</p>
                                    <p class="lms-occupancy-strip__meta">Complete RH1–RH22, then submit to allocate this tenant. Move-in {{ $tenant->currentOnboarding()->move_in_on?->format('d M Y') ?? '—' }}.</p>
                                </div>
                            </div>
                            <a href="{{ panel_route('tenants.onboarding.show', ['tenant' => $tenant, 'step' => $tenant->currentOnboarding()->current_step]) }}" class="btn btn-primary lms-btn-add">
                                Continue Onboarding
                            </a>
                        </div>
                    @else
                        <div class="lms-occupancy-strip lms-occupancy-strip--vacant">
                            <div class="lms-occupancy-strip__identity">
                                <span class="lms-occupancy-strip__icon">
                                    <i class="iconify" data-icon="bx:bx-home-alt"></i>
                                </span>
                                <div>
                                    <p class="lms-occupancy-strip__label">Occupancy</p>
                                    <p class="lms-occupancy-strip__title">No current property</p>
                                    <p class="lms-occupancy-strip__meta">Onboard this tenant to a vacant property or room. Allocation happens after onboarding is submitted.</p>
                                </div>
                            </div>
                            @if ($activeTab !== 'current')
                                <a href="{{ panel_route('tenants.edit', ['tenant' => $tenant, 'tab' => 'current']) }}" class="btn btn-primary lms-btn-add">
                                    <i class="iconify" data-icon="bx:bx-home-smile"></i>
                                    Onboard to property
                                </a>
                            @endif
                        </div>
                    @endif

                    <div class="lms-segmented" role="tablist">
                        <button class="lms-segmented__btn @if ($activeTab === 'overview') active @endif" data-bs-toggle="tab" data-bs-target="#tenant-overview" type="button">
                            <i class="iconify" data-icon="bx:bx-user"></i>
                            Overview
                        </button>
                        <button class="lms-segmented__btn @if ($activeTab === 'current') active @endif" data-bs-toggle="tab" data-bs-target="#tenant-current" type="button">
                            <i class="iconify" data-icon="bx:bx-building-house"></i>
                            Current property
                        </button>
                        <button class="lms-segmented__btn @if ($activeTab === 'history') active @endif" data-bs-toggle="tab" data-bs-target="#tenant-history" type="button">
                            <i class="iconify" data-icon="bx:bx-time-five"></i>
                            Tenancy history
                        </button>
                        <button class="lms-segmented__btn @if ($activeTab === 'documents') active @endif" data-bs-toggle="tab" data-bs-target="#tenant-documents" type="button">
                            <i class="iconify" data-icon="bx:bx-file"></i>
                            Documents
                        </button>
                    </div>

                    <div class="tab-content">
                        <div class="tab-pane fade @if ($activeTab === 'overview') show active @endif" id="tenant-overview">
                            <form action="{{ panel_route('tenants.update', $tenant) }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                @method('PUT')
                                <div class="property-form-section">
                                    <h6 class="property-form-section__title">Basic information</h6>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="first_name" class="form-label">First name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control @error('first_name') is-invalid @enderror" id="first_name" name="first_name" value="{{ old('first_name', $tenant->first_name) }}">
                                            @error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="last_name" class="form-label">Last name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control @error('last_name') is-invalid @enderror" id="last_name" name="last_name" value="{{ old('last_name', $tenant->last_name) }}">
                                            @error('last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="mobile_number" class="form-label">Mobile number <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control @error('mobile_number') is-invalid @enderror" id="mobile_number" name="mobile_number" value="{{ old('mobile_number', $tenant->mobile_number) }}">
                                            @error('mobile_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $tenant->email) }}">
                                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="date_of_birth" class="form-label">Date of birth</label>
                                            <input type="date" class="form-control @error('date_of_birth') is-invalid @enderror" id="date_of_birth" name="date_of_birth" value="{{ old('date_of_birth', $tenant->date_of_birth?->toDateString()) }}" max="{{ now()->subDay()->toDateString() }}">
                                            @error('date_of_birth')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="national_insurance_number" class="form-label">National Insurance number</label>
                                            <input type="text" class="form-control @error('national_insurance_number') is-invalid @enderror" id="national_insurance_number" name="national_insurance_number" value="{{ old('national_insurance_number', $tenant->national_insurance_number) }}" placeholder="QQ 12 34 56 C" autocomplete="off">
                                            @error('national_insurance_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                        @include('backend::admin.partials.tenant-status-field')
                                    </div>
                                </div>
                                @include('backend::admin.partials.tenant-signature-field', ['tenant' => $tenant])
                                <div class="property-form-section">
                                    <h6 class="property-form-section__title">Address</h6>
                                    @if ($current)
                                        <p class="mb-1">{{ $current->property->formattedAddress() }}</p>
                                        <p class="text-muted small mb-0">Taken from the allocated property. Update it on the property record.</p>
                                    @else
                                        <p class="text-muted mb-0">Address comes from the allocated property. Onboard this tenant to a property to see it here.</p>
                                    @endif
                                </div>
                                <div class="property-form-actions">
                                    <button type="submit" class="btn btn-primary lms-btn-add">Update Tenant</button>
                                    <a href="{{ panel_route('tenants.index') }}" class="lms-filter-btn lms-filter-btn--ghost">Back</a>
                                </div>
                            </form>
                        </div>

                        <div class="tab-pane fade @if ($activeTab === 'current') show active @endif" id="tenant-current">
                            @if ($current)
                                <div class="lms-panel">
                                    <h6 class="lms-panel__title">Current property</h6>
                                    <div class="lms-meta-grid">
                                        <div>
                                            <span class="lms-meta-grid__label">Property</span>
                                            <p class="lms-meta-grid__value">{{ $current->property->name }}</p>
                                        </div>
                                        <div>
                                            <span class="lms-meta-grid__label">Location</span>
                                            <p class="lms-meta-grid__value">{{ $current->locationLabel() }}</p>
                                        </div>
                                        <div>
                                            <span class="lms-meta-grid__label">Address</span>
                                            <p class="lms-meta-grid__value">{{ $current->property->formattedAddress() }}</p>
                                        </div>
                                        <div>
                                            <span class="lms-meta-grid__label">Started</span>
                                            <p class="lms-meta-grid__value">{{ $current->started_on->format('d M Y') }} · {{ $current->statusLabel() }}</p>
                                        </div>
                                        <div>
                                            <span class="lms-meta-grid__label">Support sessions / week</span>
                                            <p class="lms-meta-grid__value">@include('backend::partials.weekly-frequency-label', ['count' => $current->visits_per_week])</p>
                                        </div>
                                        <div>
                                            <span class="lms-meta-grid__label">Housing management checks / week</span>
                                            <p class="lms-meta-grid__value">@include('backend::partials.weekly-frequency-label', ['count' => $current->housing_checks_per_week])</p>
                                        </div>
                                        <div>
                                            <span class="lms-meta-grid__label">Support worker</span>
                                            <p class="lms-meta-grid__value">{{ $current->supportStaff?->name ?? 'Unassigned' }}</p>
                                        </div>
                                    </div>
                                    <a href="{{ panel_route('properties.edit', $current->property) }}" class="lms-filter-btn lms-filter-btn--ghost">Open property record</a>
                                </div>

                                <div class="lms-panel">
                                    <h6 class="lms-panel__title">Support tracking</h6>
                                    <p class="lms-panel__lede">Set support sessions, housing management checks, and the support worker. Support plan, risk assessment, and resident reviews stay on a 3-month cycle.</p>
                                    <form action="{{ panel_route('support-visits.frequency', $current) }}" method="POST" class="row g-3 align-items-start">
                                        @csrf
                                        @method('PUT')
                                        @include('backend::partials.support-setup-fields', [
                                            'idPrefix' => 'tenant_current',
                                            'visitsValue' => $current->visits_per_week,
                                            'checksValue' => $current->housing_checks_per_week,
                                            'staffValue' => $current->support_staff_id,
                                            'supportStaff' => $supportStaff,
                                            'colClass' => 'col-md-6',
                                        ])
                                        <div class="col-12">
                                            <button type="submit" class="lms-filter-btn lms-filter-btn--ghost">Save support tracking</button>
                                        </div>
                                    </form>
                                    <a href="{{ panel_route('support-visits.index') }}" class="btn btn-primary btn-sm mt-3">Open support work due</a>
                                </div>

                                <div class="lms-panel lms-panel--danger">
                                    <h6 class="lms-panel__title">End tenancy</h6>
                                    <p class="lms-panel__lede">Ending keeps history on both records. The tenant becomes past and the property becomes vacant.</p>
                                    <form action="{{ panel_route('tenants.tenancies.end', $tenant) }}"
                                        method="POST"
                                        class="row g-3 align-items-start"
                                        data-confirm-title="End tenancy"
                                        data-confirm-body="End this tenancy? History will be kept on both records. The tenant becomes past and the property becomes vacant."
                                        data-confirm-submit="End tenancy">
                                        @csrf
                                        @method('PUT')
                                        <div class="col-md-4">
                                            <label for="ended_on" class="form-label">End date <span class="text-danger">*</span></label>
                                            <input type="date"
                                                class="form-control @error('ended_on') is-invalid @enderror"
                                                id="ended_on"
                                                name="ended_on"
                                                value="{{ old('ended_on', $current->started_on->isFuture() ? $current->started_on->toDateString() : now()->toDateString()) }}"
                                                min="{{ $current->started_on->toDateString() }}"
                                                @unless ($current->started_on->isFuture()) max="{{ now()->toDateString() }}" @endunless>
                                            <div class="form-text">Must be on or after {{ $current->started_on->format('d M Y') }}.</div>
                                            @error('ended_on')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                        <div class="col-md-4">
                                            <button type="submit" class="btn lms-btn-danger">End tenancy</button>
                                        </div>
                                    </form>
                                </div>
                            @elseif ($tenant->currentOnboarding()?->placementProperty())
                                <div class="lms-panel">
                                    <h6 class="lms-panel__title">Onboarding in progress</h6>
                                    <p class="lms-panel__lede">{{ $tenant->full_name }} is completing RH1–RH22 for {{ $tenant->currentOnboarding()->placementLabel() }}. The tenant will be allocated when onboarding is submitted.</p>
                                    <a href="{{ panel_route('tenants.onboarding.show', ['tenant' => $tenant, 'step' => $tenant->currentOnboarding()->current_step]) }}" class="btn btn-primary">Continue Onboarding</a>
                                </div>
                            @else
                                <div class="lms-panel">
                                    <h6 class="lms-panel__title">Onboard to property</h6>
                                    <p class="lms-panel__lede">Choose the property or room, move-in date, support sessions, housing management checks, and support worker. The RH1–RH22 onboarding starts next. The tenant is allocated only after you submit onboarding.</p>
                                    @if ($assignableProperties->isEmpty())
                                        <p class="mb-0">There are no available properties. Create a property first, or free up a vacancy.</p>
                                    @else
                                        <form action="{{ panel_route('tenants.tenancies.store', $tenant) }}" method="POST" class="lms-assign-form" id="tenant-assign-form">
                                            @csrf
                                            <div class="row g-3">
                                                <div class="col-lg-6 col-md-6">
                                                    <label for="property_id" class="form-label">Property <span class="text-danger">*</span></label>
                                                    <select name="property_id" id="property_id" class="form-select @error('property_id') is-invalid @enderror" data-search-select data-search-placeholder="Search properties">
                                                        <option value="">Select property</option>
                                                        @foreach ($assignableProperties as $property)
                                                            <option value="{{ $property->id }}"
                                                                data-mode="{{ $property->rental_mode->value }}"
                                                                data-rooms='@json($property->rooms->map(fn ($room) => ["id" => $room->id, "name" => $room->name])->values())'
                                                                @selected((string) old('property_id') === (string) $property->id)>
                                                                {{ $property->name }} ({{ $property->postcode }}) · {{ $property->rental_mode->label() }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    @error('property_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                                    @error('tenant_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                                </div>
                                                <div class="col-lg-4 col-md-6" id="room-select-wrap" hidden>
                                                    <label for="room_id" class="form-label">Room <span class="text-danger">*</span></label>
                                                    <select name="room_id" id="room_id" class="form-select @error('room_id') is-invalid @enderror">
                                                        <option value="">Select room</option>
                                                    </select>
                                                    @error('room_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                                </div>
                                                <div class="col-lg-6 col-md-6">
                                                    <label for="started_on" class="form-label">Move-in date <span class="text-danger">*</span></label>
                                                    <input type="date" class="form-control @error('started_on') is-invalid @enderror" id="started_on" name="started_on" value="{{ old('started_on') }}">
                                                    @error('started_on')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                                </div>
                                            </div>
                                            <div class="row g-3">
                                                @include('backend::partials.support-setup-fields', [
                                                    'idPrefix' => 'tenant_assign',
                                                    'staffRequired' => true,
                                                    'visitsValue' => 1,
                                                    'checksValue' => 0,
                                                    'supportStaff' => $supportStaff,
                                                    'colClass' => 'col-lg-4 col-md-6',
                                                ])
                                            </div>
                                            <div class="lms-assign-form__actions">
                                                <button type="submit" class="btn btn-primary lms-btn-add">Start onboarding</button>
                                            </div>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <div class="tab-pane fade @if ($activeTab === 'history') show active @endif lms-tab-pane-flush" id="tenant-history">
                            @if ($tenant->tenancies->count() > 0)
                                <div class="table-responsive lms-table-shell">
                                    <table class="table table-hover lms-data-table align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th>Property</th>
                                                <th>Location</th>
                                                <th>Start</th>
                                                <th>End</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($tenant->tenancies as $tenancy)
                                                <tr>
                                                    <td>
                                                        <a href="{{ panel_route('properties.edit', $tenancy->property) }}">{{ $tenancy->property->name }}</a>
                                                        <div class="small text-muted">{{ $tenancy->property->postcode }}</div>
                                                    </td>
                                                    <td>{{ $tenancy->locationLabel() }}</td>
                                                    <td>{{ $tenancy->started_on->format('d M Y') }}</td>
                                                    <td>{{ $tenancy->ended_on?->format('d M Y') ?? '—' }}</td>
                                                    <td>
                                                        @if ($tenancy->isCurrent())
                                                            <span class="lms-badge lms-badge--success"><span class="lms-badge__dot"></span>{{ $tenancy->statusLabel() }}</span>
                                                        @else
                                                            <span class="lms-badge lms-badge--muted"><span class="lms-badge__dot"></span>{{ $tenancy->statusLabel() }}</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <p class="mb-0 text-muted">No tenancy records.</p>
                            @endif
                        </div>

                        <div class="tab-pane fade @if ($activeTab === 'documents') show active @endif" id="tenant-documents">
                            <div class="property-form-section">
                                <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
                                    <div>
                                        <h6 class="property-form-section__title mb-1">Generate document</h6>
                                        <p class="text-muted small mb-0">Create a supported-housing document from a template. Tenant and property details are filled in automatically where available.</p>
                                    </div>
                                    <a href="{{ panel_route('tenants.documents.generate', $tenant) }}" class="btn btn-primary lms-btn-add">
                                        <i class="iconify" data-icon="bx:bx-file"></i>
                                        Generate from template
                                    </a>
                                </div>
                            </div>
                            <div class="property-form-section">
                                <h6 class="property-form-section__title">Saved documents</h6>
                                @include('backend::partials.document-folders', [
                                    'documents' => $tenant->documents,
                                    'manageable' => true,
                                    'listPartial' => 'backend::admin.partials.tenant-documents-list',
                                    'viewRouteName' => backend_panel().'.tenants.documents.view',
                                    'downloadRouteName' => backend_panel().'.tenants.documents.download',
                                    'updateRouteName' => backend_panel().'.tenants.documents.update',
                                    'destroyRouteName' => backend_panel().'.tenants.documents.destroy',
                                    'parent' => $tenant,
                                ])
                            </div>
                            <form action="{{ panel_route('tenants.documents.store', $tenant) }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <div class="property-form-section">
                                    <h6 class="property-form-section__title">Upload documents</h6>
                                    <p class="text-muted small">Existing files are kept. Upload additional documents below.</p>
                                    @include('backend::admin.partials.documents-field', ['required' => true])
                                </div>
                                <div class="property-form-actions">
                                    <button type="submit" class="btn btn-primary lms-btn-add">Upload documents</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="{{ asset('js/backend/signature-pad.js') }}?v={{ filemtime(public_path('js/backend/signature-pad.js')) }}"></script>
    <script src="{{ asset('js/backend/search-select.js') }}?v={{ filemtime(public_path('js/backend/search-select.js')) }}"></script>
    <script>
        (function () {
            var propertySelect = document.getElementById('property_id');
            var roomWrap = document.getElementById('room-select-wrap');
            var roomSelect = document.getElementById('room_id');
            var propertyCol = propertySelect ? propertySelect.closest('.col-lg-4, .col-lg-6, .col-md-6') : null;
            var moveInCol = document.getElementById('started_on') ? document.getElementById('started_on').closest('.col-lg-4, .col-lg-6, .col-md-6') : null;
            if (!propertySelect || !roomWrap || !roomSelect) return;

            var oldRoomId = @json(old('room_id'));

            function setPlacementWidth(perRoom) {
                [propertyCol, roomWrap, moveInCol].forEach(function (col) {
                    if (!col) return;
                    col.classList.remove('col-lg-4', 'col-lg-6');
                    col.classList.add(perRoom ? 'col-lg-4' : 'col-lg-6');
                });
            }

            function syncRooms() {
                var option = propertySelect.options[propertySelect.selectedIndex];
                var mode = option ? option.getAttribute('data-mode') : null;
                var rooms = [];
                try {
                    rooms = option && option.getAttribute('data-rooms') ? JSON.parse(option.getAttribute('data-rooms')) : [];
                } catch (e) {
                    rooms = [];
                }

                roomSelect.innerHTML = '<option value="">Select room</option>';
                if (mode === 'per_room') {
                    roomWrap.hidden = false;
                    setPlacementWidth(true);
                    rooms.forEach(function (room) {
                        var opt = document.createElement('option');
                        opt.value = room.id;
                        opt.textContent = room.name;
                        if (String(oldRoomId) === String(room.id)) opt.selected = true;
                        roomSelect.appendChild(opt);
                    });
                } else {
                    roomWrap.hidden = true;
                    roomSelect.value = '';
                    setPlacementWidth(false);
                }
            }

            propertySelect.addEventListener('change', function () {
                oldRoomId = null;
                syncRooms();
            });
            syncRooms();
        })();

        (function () {
            var modalEl = document.getElementById('renameDocumentModal');
            if (!modalEl) return;
            modalEl.addEventListener('show.bs.modal', function (event) {
                var button = event.relatedTarget;
                if (!button) return;
                document.getElementById('renameDocumentForm').action = button.getAttribute('data-rename-url');
                document.getElementById('renameDocumentName').value = button.getAttribute('data-rename-name') || '';
            });
        })();
    </script>
@endsection
