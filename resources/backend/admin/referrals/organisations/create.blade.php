@extends('backend::'.backend_panel().'.layouts.app')

@section('title', 'Add referral organisation')

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card lms-page-card">
                <div class="card-header lms-page-header">
                    <div class="lms-page-header__copy">
                        <a href="{{ panel_route('referrals.organisations.index') }}" class="lms-page-header__back">
                            <i class="iconify" data-icon="bx:bx-chevron-left"></i>
                            Organisations
                        </a>
                        <p class="lms-page-header__eyebrow">Referrals</p>
                        <h5 class="lms-page-header__title">Add organisation</h5>
                        <p class="lms-page-header__subtitle">Save who they are, how to reach them, and who they refer.</p>
                    </div>
                </div>
                <div class="card-body">
                    <form action="{{ panel_route('referrals.organisations.store') }}" method="POST">
                        @csrf
                        @include('backend::admin.referrals.partials.organisation-fields', [
                            'organisation' => $organisation,
                            'contacts' => $contacts,
                            'showNote' => true,
                        ])
                        <div class="property-form-actions">
                            <button type="submit" class="btn btn-primary lms-btn-add">Save organisation</button>
                            <a href="{{ panel_route('referrals.organisations.index') }}" class="lms-filter-btn lms-filter-btn--ghost">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    @include('backend::admin.referrals.partials.contact-rows-script')
@endsection
