@extends('backend::'.backend_panel().'.layouts.app')

@section('title', $person->name)

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card lms-page-card lms-record">
                <div class="card-header lms-page-header lms-record__header">
                    <a href="{{ panel_route('referrals.people.index') }}" class="lms-page-header__back">
                        <i class="iconify" data-icon="bx:bx-chevron-left"></i>
                        People
                    </a>
                    <div class="lms-record__identity">
                        <div class="lms-record__person">
                            <span class="lms-person__initials lms-record__avatar"><i class="iconify" data-icon="bx:bx-user"></i></span>
                            <div class="lms-record__who">
                                <p class="lms-page-header__eyebrow mb-1">Referrals</p>
                                <h5 class="lms-page-header__title">{{ $person->name }}</h5>
                                <p class="lms-page-header__subtitle">{{ $person->contactLine() }}</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <dl class="lms-facts mb-4">
                        <div>
                            <dt>Name</dt>
                            <dd>{{ $person->name }}</dd>
                        </div>
                        <div>
                            <dt>Phone</dt>
                            <dd>{{ $person->phone ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt>Email</dt>
                            <dd>{{ $person->email ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt>Gender</dt>
                            <dd>{{ $person->gender->label() }}</dd>
                        </div>
                        <div>
                            <dt>Room or flat</dt>
                            <dd>{{ $person->accommodation->label() }}</dd>
                        </div>
                        <div>
                            <dt>Move in by</dt>
                            <dd>{{ $person->move_in_by?->format('d M Y') ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt>Where they live now</dt>
                            <dd>{{ $person->current_address ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt>Referred by</dt>
                            <dd>
                                @if ($person->organisation)
                                    <a href="{{ panel_route('referrals.organisations.show', $person->organisation) }}">{{ $person->organisation->name }}</a>
                                @else
                                    —
                                @endif
                            </dd>
                        </div>
                    </dl>

                    <section class="lms-record__section">
                        <div class="lms-record__section-head">
                            <h6>Current situation</h6>
                        </div>
                        @if ($person->situation)
                            <p class="mb-0">{!! nl2br(e($person->situation)) !!}</p>
                        @else
                            <div class="lms-record-empty">
                                <span class="lms-record-empty__icon"><i class="iconify" data-icon="bx:bx-note"></i></span>
                                <div>
                                    <p class="lms-record-empty__title">No situation recorded</p>
                                    <p class="lms-record-empty__text">Nothing has been written about their current situation.</p>
                                </div>
                            </div>
                        @endif
                    </section>

                    @include('backend::partials.record-edit-footer', [
                        'editUrl' => panel_route('referrals.people.edit', $person),
                    ])
                </div>
            </div>
        </div>
    </div>
@endsection
