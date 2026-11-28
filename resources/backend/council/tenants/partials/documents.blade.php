@if ($documents->isNotEmpty())
    <div class="table-responsive lms-table-shell">
        <table class="table table-hover lms-data-table align-middle mb-0">
            <thead>
                <tr>
                    <th>File</th>
                    <th class="d-none d-md-table-cell">Type</th>
                    <th>Size</th>
                    <th class="d-none d-lg-table-cell">Added</th>
                    <th class="text-end">Action</th>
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
                                <span class="lms-file__name" title="{{ $document->original_name }}">{{ $document->original_name }}</span>
                            </div>
                        </td>
                        <td class="d-none d-md-table-cell">
                            <span class="lms-file__type">{{ $document->extensionLabel() }}</span>
                        </td>
                        <td>{{ $document->formattedSize() }}</td>
                        <td class="d-none d-lg-table-cell">{{ $document->created_at?->format('d M Y') }}</td>
                        <td class="text-end">
                            <div class="lms-actions justify-content-end flex-wrap">
                                <a href="{{ route('council.tenants.documents.view', [$tenant, $document]) }}" class="lms-action-btn lms-action-btn--edit" target="_blank" rel="noopener">
                                    <i class="iconify" data-icon="bx:bx-show"></i>
                                    <span>View</span>
                                </a>
                                <a href="{{ route('council.tenants.documents.download', [$tenant, $document]) }}" class="lms-action-btn lms-action-btn--edit">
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
    <p class="text-muted mb-0">No documents for this tenant.</p>
@endif
