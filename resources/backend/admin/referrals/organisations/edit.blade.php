@extends('backend::'.backend_panel().'.layouts.app')

@section('title', $organisation->name)

@section('content')
    <div class="row g-4">
        <div class="col-12">
            <div class="card lms-page-card">
                <div class="card-header lms-page-header">
                    <div class="lms-page-header__copy">
                        <a href="{{ panel_route('referrals.organisations.index') }}" class="lms-page-header__back">
                            <i class="iconify" data-icon="bx:bx-chevron-left"></i>
                            Organisations
                        </a>
                        <p class="lms-page-header__eyebrow">Referrals</p>
                        <h5 class="lms-page-header__title">{{ $organisation->name }}</h5>
                        <p class="lms-page-header__subtitle">Details, contacts, and the notes they have given you.</p>
                    </div>
                    <form action="{{ panel_route('referrals.organisations.destroy', $organisation) }}" method="POST" data-confirm-title="Delete organisation" data-confirm-body="Delete {{ $organisation->name }}? Contacts and notes are removed. People already on the waiting list stay, without this organisation." data-confirm-submit="Delete">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="lms-action-btn lms-action-btn--delete">
                            <i class="iconify" data-icon="bx:bx-trash"></i>
                            <span>Delete</span>
                        </button>
                    </form>
                </div>
                <div class="card-body">
                    <form action="{{ panel_route('referrals.organisations.update', $organisation) }}" method="POST">
                        @csrf
                        @method('PUT')
                        @include('backend::admin.referrals.partials.organisation-fields', [
                            'organisation' => $organisation,
                            'contacts' => $contacts,
                            'showNote' => false,
                        ])
                        <div class="property-form-actions">
                            <button type="submit" class="btn btn-primary lms-btn-add">Save changes</button>
                            <a href="{{ panel_route('referrals.organisations.index') }}" class="lms-filter-btn lms-filter-btn--ghost">Back to list</a>
                        </div>
                    </form>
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
                    <form action="{{ panel_route('referrals.organisations.notes.store', $organisation) }}" method="POST" class="mb-4">
                        @csrf
                        <label for="body" class="form-label">Add a note</label>
                        <textarea name="body" id="body" rows="3" class="form-control @error('body') is-invalid @enderror" maxlength="5000" placeholder="What they told you, and when you should follow up.">{{ old('body') }}</textarea>
                        @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <button type="submit" class="btn btn-primary mt-3">Add note</button>
                    </form>

                    @forelse ($organisation->notes as $note)
                        <div class="border-top pt-3 mt-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                <div>
                                    <div class="fw-semibold">{{ $note->authorName() }}</div>
                                    <div class="small text-muted">{{ $note->created_at->timezone(config('app.timezone'))->format('d M Y, H:i') }}</div>
                                </div>
                                <form action="{{ panel_route('referrals.organisations.notes.destroy', [$organisation, $note]) }}" method="POST" data-confirm-title="Remove note" data-confirm-body="Remove this note?" data-confirm-submit="Remove">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                                </form>
                            </div>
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
                    <a href="{{ panel_route('referrals.people.create', ['organisation' => $organisation->id]) }}" class="btn btn-primary lms-btn-add">
                        <i class="iconify" data-icon="bx:bx-plus"></i>
                        Add person
                    </a>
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

@section('scripts')
    @include('backend::admin.referrals.partials.contact-rows-script')
@endsection
