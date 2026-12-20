@if ($documents->isNotEmpty())
    <div class="table-responsive lms-table-shell">
        <table class="table table-hover lms-data-table align-middle mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th class="d-none d-md-table-cell">Reference</th>
                    <th>Status</th>
                    <th class="d-none d-lg-table-cell">Updated</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($documents as $document)
                    <tr>
                        <td>
                            <div class="lms-file">
                                <span class="lms-file__icon">
                                    <i class="iconify" data-icon="bx:bx-file"></i>
                                </span>
                                <div class="lms-file__meta">
                                    <span class="lms-file__name" title="{{ $document->displayName() }}">{{ $document->displayName() }}</span>
                                    @if ($document->name && $document->name !== $document->original_name)
                                        <span class="lms-file__source" title="Original filename">{{ $document->original_name }}</span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="d-none d-md-table-cell">{{ $document->reference_code ?: $document->extensionLabel() }}</td>
                        <td>
                            @if ($document->onboardingSubmission)
                                <span class="lms-badge {{ $document->onboardingSubmission->status->badgeClass() }}">
                                    <span class="lms-badge__dot"></span>{{ $document->onboardingSubmission->status->label() }}
                                </span>
                            @else
                                {{ $document->formattedSize() }}
                            @endif
                        </td>
                        <td class="d-none d-lg-table-cell">{{ $document->updated_at?->format('d M Y H:i') }}</td>
                        <td class="text-end">
                            <div class="lms-actions justify-content-end">
                                <a href="{{ route($viewRouteName, [$parent, $document]) }}"
                                    class="lms-action-btn lms-action-btn--view"
                                    target="_blank"
                                    rel="noopener"
                                    title="View">
                                    <i class="iconify" data-icon="bx:bx-show"></i>
                                    <span>View</span>
                                </a>
                                <a href="{{ route($downloadRouteName, [$parent, $document]) }}"
                                    class="lms-action-btn lms-action-btn--edit"
                                    title="Download">
                                    <i class="iconify" data-icon="bx:bx-download"></i>
                                    <span>Download</span>
                                </a>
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
