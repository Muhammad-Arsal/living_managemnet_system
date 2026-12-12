@extends('backend::admin.layouts.app')

@section('title', 'Event Types')

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card lms-page-card">
                <div class="card-header lms-page-header">
                    <div class="lms-page-header__copy">
                        <p class="lms-page-header__eyebrow">Settings</p>
                        <h5 class="lms-page-header__title">Event Types</h5>
                        <p class="lms-page-header__subtitle">Colour-coded types used when creating diary entries.</p>
                    </div>
                    <a href="{{ route('admin.settings.event-types.create') }}" class="btn btn-primary lms-btn-add">
                        <i class="iconify" data-icon="bx:bx-plus"></i>
                        Add Event Type
                    </a>
                </div>
                <div class="card-body">
                    @if ($eventTypes->count() > 0)
                        <div class="table-responsive lms-table-shell">
                            <table class="table table-hover lms-data-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th class="d-none d-sm-table-cell">Colour</th>
                                        <th>Status</th>
                                        <th class="d-none d-md-table-cell">Order</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($eventTypes as $eventType)
                                        <tr>
                                            <td>
                                                <span class="d-inline-flex align-items-center gap-2">
                                                    <span class="d-inline-block rounded-circle flex-shrink-0" style="width: 0.75rem; height: 0.75rem; background-color: {{ $eventType->color }};" aria-hidden="true"></span>
                                                    <span class="lms-person__name">{{ $eventType->name }}</span>
                                                </span>
                                            </td>
                                            <td class="d-none d-sm-table-cell"><code>{{ $eventType->color }}</code></td>
                                            <td>
                                                @if ($eventType->is_active)
                                                    <span class="lms-badge lms-badge--success"><span class="lms-badge__dot"></span>Active</span>
                                                @else
                                                    <span class="lms-badge lms-badge--muted"><span class="lms-badge__dot"></span>Inactive</span>
                                                @endif
                                            </td>
                                            <td class="d-none d-md-table-cell">{{ $eventType->sort_order }}</td>
                                            <td class="text-end">
                                                <div class="lms-actions justify-content-end">
                                                    <a href="{{ route('admin.settings.event-types.edit', $eventType) }}" class="lms-action-btn lms-action-btn--edit">
                                                        <i class="iconify" data-icon="bx:bx-edit-alt"></i>
                                                        <span>Edit</span>
                                                    </a>
                                                    <form action="{{ route('admin.settings.event-types.destroy', $eventType) }}"
                                                        method="POST"
                                                        class="d-inline"
                                                        data-confirm-title="Delete event type"
                                                        data-confirm-body="Delete {{ $eventType->name }}? Types already used by diary entries cannot be deleted."
                                                        data-confirm-submit="Delete">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="lms-action-btn lms-action-btn--delete">
                                                            <i class="iconify" data-icon="bx:bx-trash"></i>
                                                            <span>Delete</span>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3">{{ $eventTypes->links() }}</div>
                    @else
                        <div class="lms-empty-state">
                            <div class="lms-empty-state__icon">
                                <i class="iconify" data-icon="bx:bx-calendar-event"></i>
                            </div>
                            <p class="mb-3">No event types found.</p>
                            <a href="{{ route('admin.settings.event-types.create') }}" class="btn btn-primary">Create First Type</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
