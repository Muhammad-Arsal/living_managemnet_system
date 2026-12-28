@php
    $includeRenameModal = $includeRenameModal ?? true;
@endphp
@if ($documents->isNotEmpty())
    <div class="table-responsive lms-table-shell">
        <table class="table table-hover lms-data-table align-middle mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Reference</th>
                    <th>Status</th>
                    <th class="d-none d-lg-table-cell">Updated</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($documents as $document)
                    @php $submission = $document->onboardingSubmission; @endphp
                    <tr>
                        <td>
                            <div class="lms-file">
                                <span class="lms-file__icon"><i class="iconify" data-icon="bx:bx-file"></i></span>
                                <div class="lms-file__meta">
                                    <span class="lms-file__name" title="{{ $document->displayName() }}">{{ $document->displayName() }}</span>
                                    @if ($document->name && $document->name !== $document->original_name)
                                        <span class="lms-file__source" title="Original filename">{{ $document->original_name }}</span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>{{ $document->reference_code ?: '—' }}</td>
                        <td>
                            @if ($submission)
                                <span class="lms-badge {{ $submission->status->badgeClass() }}">
                                    <span class="lms-badge__dot"></span>{{ $submission->status->label() }}
                                </span>
                            @else
                                <span class="lms-badge lms-badge--muted"><span class="lms-badge__dot"></span>Uploaded</span>
                            @endif
                        </td>
                        <td class="d-none d-lg-table-cell">{{ $document->updated_at?->format('d M Y H:i') }}</td>
                        <td class="text-end">
                            <div class="lms-actions justify-content-end flex-wrap">
                                <a href="{{ route($viewRouteName, [$parent, $document]) }}" class="lms-action-btn lms-action-btn--view" target="_blank" rel="noopener">
                                    <i class="iconify" data-icon="bx:bx-show"></i><span>View</span>
                                </a>
                                <a href="{{ route($downloadRouteName, [$parent, $document]) }}" class="lms-action-btn lms-action-btn--edit">
                                    <i class="iconify" data-icon="bx:bx-download"></i><span>Download</span>
                                </a>
                                @if ($document->isOnboardingGenerated())
                                    <a href="{{ panel_route('tenants.documents.edit', [$parent, $document]) }}" class="lms-action-btn lms-action-btn--edit">
                                        <i class="iconify" data-icon="bx:bx-edit-alt"></i><span>Edit</span>
                                    </a>
                                @endif
                                <button type="button"
                                    class="lms-action-btn lms-action-btn--edit"
                                    data-bs-toggle="modal"
                                    data-bs-target="#renameDocumentModal"
                                    data-rename-url="{{ route($updateRouteName, [$parent, $document]) }}"
                                    data-rename-name="{{ $document->displayName() }}">
                                    <i class="iconify" data-icon="bx:bx-rename"></i><span>Rename</span>
                                </button>
                                <form action="{{ route($destroyRouteName, [$parent, $document]) }}"
                                    method="POST"
                                    class="d-inline"
                                    data-confirm-title="Remove document"
                                    data-confirm-body="Remove {{ $document->displayName() }}? This cannot be undone."
                                    data-confirm-submit="Delete">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="lms-action-btn lms-action-btn--delete">
                                        <i class="iconify" data-icon="bx:bx-trash"></i><span>Delete</span>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($includeRenameModal)
        <div class="modal fade" id="renameDocumentModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" id="renameDocumentForm">
                        @csrf
                        @method('PUT')
                        <div class="modal-header">
                            <h5 class="modal-title">Rename document</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <label class="form-label" for="renameDocumentName">Document name</label>
                            <input type="text" class="form-control" id="renameDocumentName" name="name" maxlength="150" required>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Save name</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@else
    <div class="lms-empty-state py-4">
        <div class="lms-empty-state__icon"><i class="iconify" data-icon="bx:bx-file"></i></div>
        <p class="mb-0">No documents uploaded yet.</p>
    </div>
@endif
