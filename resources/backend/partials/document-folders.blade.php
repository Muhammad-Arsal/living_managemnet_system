@php
    $sections = \App\Support\DocumentFolderGrouper::sections($documents);
    $manageable = $manageable ?? false;
    $listPartial = $listPartial ?? 'backend::admin.partials.documents-list-readonly';
@endphp

@if ($documents->isEmpty())
    @include($listPartial, [
        'documents' => $documents,
        'viewRouteName' => $viewRouteName ?? null,
        'downloadRouteName' => $downloadRouteName ?? null,
        'updateRouteName' => $updateRouteName ?? null,
        'destroyRouteName' => $destroyRouteName ?? null,
        'parent' => $parent ?? null,
        'tenant' => $tenant ?? null,
        'includeRenameModal' => false,
    ])
@else
    <div class="lms-doc-folders">
        @foreach ($sections as $section)
            <section class="lms-doc-folders__section">
                <div class="lms-doc-folders__section-head">
                    <h6>{{ $section['label'] }}</h6>
                    <span>{{ collect($section['folders'])->sum(fn ($folder) => $folder['documents']->count()) }}</span>
                </div>
                @if ($section['folders'] === [])
                    <p class="text-muted small mb-0">No documents yet.</p>
                @endif
                <div class="lms-doc-folders__list">
                    @foreach ($section['folders'] as $folder)
                        <details class="lms-doc-folder" @if ($loop->first && $section['key'] === 'onboarding') open @endif>
                            <summary class="lms-doc-folder__summary">
                                <span class="lms-doc-folder__icon" aria-hidden="true">
                                    <i class="iconify" data-icon="bx:bx-folder"></i>
                                </span>
                                <span class="lms-doc-folder__name">{{ $folder['label'] }}</span>
                                <span class="lms-doc-folder__count">{{ $folder['documents']->count() }}</span>
                            </summary>
                            <div class="lms-doc-folder__body">
                                @include($listPartial, [
                                    'documents' => $folder['documents'],
                                    'viewRouteName' => $viewRouteName ?? null,
                                    'downloadRouteName' => $downloadRouteName ?? null,
                                    'updateRouteName' => $updateRouteName ?? null,
                                    'destroyRouteName' => $destroyRouteName ?? null,
                                    'parent' => $parent ?? null,
                                    'tenant' => $tenant ?? null,
                                    'includeRenameModal' => false,
                                ])
                            </div>
                        </details>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    @if ($manageable)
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
@endif
