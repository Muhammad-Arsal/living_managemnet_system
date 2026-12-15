@if ($documents->isNotEmpty())
    <div class="table-responsive lms-table-shell">
        <table class="table table-hover lms-data-table align-middle mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th class="d-none d-md-table-cell">Type</th>
                    <th>Size</th>
                    <th class="d-none d-lg-table-cell">Uploaded</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($documents as $document)
                    <tr>
                        <td>
                            <div class="lms-file lms-file--named">
                                <span class="lms-file__icon">
                                    <i class="iconify" data-icon="bx:bx-file"></i>
                                </span>
                                <div class="lms-file__meta">
                                    <form action="{{ route($updateRouteName, [$parent, $document]) }}" method="POST" class="lms-doc-name-form">
                                        @csrf
                                        @method('PUT')
                                        <div class="input-group input-group-sm">
                                            <input type="text"
                                                name="name"
                                                class="form-control @error('name') is-invalid @enderror"
                                                value="{{ old('name', $document->displayName()) }}"
                                                maxlength="150"
                                                aria-label="Document name"
                                                required>
                                            <button type="submit" class="btn btn-outline-secondary" title="Save name">
                                                <i class="iconify" data-icon="bx:bx-check"></i>
                                                <span class="d-none d-xl-inline">Save</span>
                                            </button>
                                        </div>
                                    </form>
                                    @if ($document->name && $document->name !== $document->original_name)
                                        <span class="lms-file__source" title="Original filename">{{ $document->original_name }}</span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="d-none d-md-table-cell">
                            <span class="lms-file__type">{{ $document->extensionLabel() }}</span>
                        </td>
                        <td>{{ $document->formattedSize() }}</td>
                        <td class="d-none d-lg-table-cell">{{ $document->created_at?->format('d M Y') }}</td>
                        <td class="text-end">
                            <div class="lms-actions justify-content-end flex-wrap">
                                <a href="{{ route($viewRouteName, [$parent, $document]) }}"
                                    class="lms-action-btn lms-action-btn--view"
                                    target="_blank"
                                    rel="noopener">
                                    <i class="iconify" data-icon="bx:bx-show"></i>
                                    <span>View</span>
                                </a>
                                <a href="{{ route($downloadRouteName, [$parent, $document]) }}" class="lms-action-btn lms-action-btn--edit">
                                    <i class="iconify" data-icon="bx:bx-download"></i>
                                    <span>Download</span>
                                </a>
                                <form action="{{ route($destroyRouteName, [$parent, $document]) }}"
                                    method="POST"
                                    class="d-inline"
                                    data-confirm-title="Remove document"
                                    data-confirm-body="Remove {{ $document->displayName() }}? This cannot be undone."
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
@else
    <div class="lms-empty-state py-4">
        <div class="lms-empty-state__icon">
            <i class="iconify" data-icon="bx:bx-file"></i>
        </div>
        <p class="mb-0">No documents uploaded yet.</p>
    </div>
@endif
