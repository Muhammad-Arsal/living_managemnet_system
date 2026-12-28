@extends('backend::'.backend_panel().'.layouts.app')

@section('title', $organisation->name)

@section('content')
    <div class="row g-4">
        <div class="col-12">
            <div class="card lms-page-card lms-record">
                <div class="card-header lms-page-header lms-record__header">
                    <a href="{{ panel_route('referrals.organisations.index') }}" class="lms-page-header__back">
                        <i class="iconify" data-icon="bx:bx-chevron-left"></i>
                        Organisations
                    </a>
                    <div class="lms-record__identity">
                        <div class="lms-record__person">
                            <span class="lms-person__initials lms-record__avatar"><i class="iconify" data-icon="bx:bx-buildings"></i></span>
                            <div class="lms-record__who">
                                <p class="lms-page-header__eyebrow mb-1">Referrals</p>
                                <h5 class="lms-page-header__title">{{ $organisation->name }}</h5>
                                <p class="lms-page-header__subtitle">{{ $organisation->primaryContactLine() }}</p>
                            </div>
                        </div>
                        <span class="lms-badge {{ $organisation->status->badgeClass() }}"><span class="lms-badge__dot"></span>{{ $organisation->status->label() }}</span>
                    </div>
                </div>
                <div class="card-body">
                    <dl class="lms-facts mb-4">
                        <div>
                            <dt>Name</dt>
                            <dd>{{ $organisation->name }}</dd>
                        </div>
                        <div>
                            <dt>Status</dt>
                            <dd>{{ $organisation->status->label() }}</dd>
                        </div>
                        <div>
                            <dt>Client base</dt>
                            <dd>{{ $organisation->client_base ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt>People waiting</dt>
                            <dd>{{ $organisation->people_count }}</dd>
                        </div>
                    </dl>

                    <section class="lms-record__section">
                        <div class="lms-record__section-head">
                            <h6>Contacts</h6>
                            <span>{{ $organisation->contacts->count() }}</span>
                        </div>
                        @if ($organisation->contacts->isNotEmpty())
                            <div class="table-responsive lms-table-shell">
                                <table class="table table-hover lms-data-table align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Phone</th>
                                            <th>Email</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($organisation->contacts as $contact)
                                            <tr>
                                                <td>{{ $contact->name ?: '—' }}</td>
                                                <td>{{ $contact->phone ?: '—' }}</td>
                                                <td>{{ $contact->email ?: '—' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="lms-record-empty">
                                <span class="lms-record-empty__icon"><i class="iconify" data-icon="bx:bx-phone"></i></span>
                                <div>
                                    <p class="lms-record-empty__title">No contacts</p>
                                    <p class="lms-record-empty__text">No contact details have been saved for this organisation.</p>
                                </div>
                            </div>
                        @endif
                    </section>

                    @include('backend::partials.record-edit-footer', [
                        'editUrl' => panel_route('referrals.organisations.edit', $organisation),
                    ])
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card lms-page-card h-100">
                <div class="card-header lms-page-header">
                    <div class="lms-page-header__copy">
                        <p class="lms-page-header__eyebrow">Notes</p>
                        <h5 class="lms-page-header__title">What they have said</h5>
                    </div>
                </div>
                <div class="card-body">
                    @forelse ($organisation->notes as $note)
                        <div class="{{ $loop->first ? '' : 'border-top pt-3 mt-3' }}">
                            <div class="fw-semibold">{{ $note->authorName() }}</div>
                            <div class="small text-muted">{{ $note->created_at->timezone(config('app.timezone'))->format('d M Y, H:i') }}</div>
                            <p class="mb-0 mt-2">{!! nl2br(e($note->body)) !!}</p>
                        </div>
                    @empty
                        <p class="text-muted mb-0">No notes yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card lms-page-card h-100">
                <div class="card-header lms-page-header">
                    <div class="lms-page-header__copy">
                        <p class="lms-page-header__eyebrow">Waiting list</p>
                        <h5 class="lms-page-header__title">People from here</h5>
                        <p class="lms-page-header__subtitle">{{ $organisation->people_count }} still waiting.</p>
                    </div>
                </div>
                <div class="card-body">
                    @forelse ($organisation->people as $person)
                        <div class="d-flex flex-wrap justify-content-between gap-2 {{ $loop->last ? '' : 'border-bottom pb-3 mb-3' }}">
                            <div>
                                <a href="{{ panel_route('referrals.people.show', $person) }}" class="fw-semibold">{{ $person->name }}</a>
                                <div class="small text-muted">
                                    {{ $person->gender->label() }} · {{ $person->accommodation->label() }}
                                    @if ($person->move_in_by)
                                        · Move in {{ $person->move_in_by->format('d M Y') }}
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted mb-0">Nobody from this organisation is on the waiting list.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
