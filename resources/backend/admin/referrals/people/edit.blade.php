@extends('backend::'.backend_panel().'.layouts.app')

@section('title', $person->name)

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card lms-page-card">
                <div class="card-header lms-page-header">
                    <div class="lms-page-header__copy">
                        <a href="{{ panel_route('referrals.people.index') }}" class="lms-page-header__back">
                            <i class="iconify" data-icon="bx:bx-chevron-left"></i>
                            People
                        </a>
                        <p class="lms-page-header__eyebrow">Referrals</p>
                        <h5 class="lms-page-header__title">{{ $person->name }}</h5>
                        <p class="lms-page-header__subtitle">Update their situation, or remove them when they are no longer looking.</p>
                    </div>
                    <form action="{{ panel_route('referrals.people.destroy', $person) }}" method="POST" data-confirm-title="Remove from waiting list" data-confirm-body="Remove {{ $person->name }} from the waiting list?" data-confirm-submit="Remove">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="lms-action-btn lms-action-btn--delete">
                            <i class="iconify" data-icon="bx:bx-trash"></i>
                            <span>Remove</span>
                        </button>
                    </form>
                </div>
                <div class="card-body">
                    <form action="{{ panel_route('referrals.people.update', $person) }}" method="POST">
                        @csrf
                        @method('PUT')
                        @include('backend::admin.referrals.partials.person-fields')
                        <div class="property-form-actions">
                            <button type="submit" class="btn btn-primary lms-btn-add">Save changes</button>
                            <a href="{{ panel_route('referrals.people.index') }}" class="lms-filter-btn lms-filter-btn--ghost">Back to list</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
