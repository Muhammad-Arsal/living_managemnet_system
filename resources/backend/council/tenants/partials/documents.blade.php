@if ($documents->isNotEmpty())
    <ul class="lms-docs">
        @foreach ($documents as $document)
            <li class="lms-docs__item">
                <span class="lms-file__icon">
                    <i class="iconify" data-icon="bx:bx-file"></i>
                </span>
                <div class="lms-docs__copy">
                    <p class="lms-docs__name" title="{{ $document->original_name }}">{{ $document->original_name }}</p>
                    <p class="lms-docs__meta">{{ $document->extensionLabel() }} · {{ $document->formattedSize() }}@if ($document->created_at) · {{ $document->created_at->format('d M Y') }}@endif</p>
                </div>
                <div class="lms-docs__actions">
                    <a href="{{ route('council.tenants.documents.view', [$tenant, $document]) }}" class="lms-docs__btn" target="_blank" rel="noopener">
                        <i class="iconify" data-icon="bx:bx-show"></i>
                        <span>View</span>
                    </a>
                    <a href="{{ route('council.tenants.documents.download', [$tenant, $document]) }}" class="lms-docs__btn">
                        <i class="iconify" data-icon="bx:bx-download"></i>
                        <span>Download</span>
                    </a>
                </div>
            </li>
        @endforeach
    </ul>
@else
    <div class="lms-record-empty">
        <span class="lms-record-empty__icon">
            <i class="iconify" data-icon="bx:bx-file"></i>
        </span>
        <div>
            <p class="lms-record-empty__title">No documents</p>
            <p class="lms-record-empty__text">Nothing has been uploaded or generated for this tenant.</p>
        </div>
    </div>
@endif
