@extends('backend::'.backend_panel().'.layouts.app')

@section('title', 'Add referral person')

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
                        <h5 class="lms-page-header__title">Add person</h5>
                        <p class="lms-page-header__subtitle">Someone who is looking for a room or a flat and is not a tenant yet.</p>
                    </div>
                </div>
                <div class="card-body">
                    <form action="{{ panel_route('referrals.people.store') }}" method="POST">
                        @csrf
                        @include('backend::admin.referrals.partials.person-fields')
                        <div class="property-form-actions">
                            <button type="submit" class="btn btn-primary lms-btn-add">Add to waiting list</button>
                            <a href="{{ panel_route('referrals.people.index') }}" class="lms-filter-btn lms-filter-btn--ghost">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
