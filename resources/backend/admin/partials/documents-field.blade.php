@php
    $documentMimes = implode(', ', config('documents.mimes', []));
    $documentMaxMb = number_format(((int) config('documents.max_kilobytes', 10240)) / 1024, 0);
    $documentMaxFiles = (int) config('documents.max_files', 10);
    $inputId = $inputId ?? 'documents';
    $required = $required ?? false;
    $namesId = $inputId.'-names';
@endphp
<p class="text-muted small">{{ $required ? '' : 'Optional. ' }}Up to {{ $documentMaxFiles }} files, {{ $documentMaxMb }} MB each. Allowed: {{ $documentMimes }}. You can give each file a name in the CRM.</p>
<input type="file"
    class="form-control mb-3 @error('documents') is-invalid @enderror @error('documents.*') is-invalid @enderror"
    id="{{ $inputId }}"
    name="documents[]"
    multiple
    data-document-names-target="{{ $namesId }}">
@error('documents')
    <div class="invalid-feedback d-block">{{ $message }}</div>
@enderror
@error('documents.*')
    <div class="invalid-feedback d-block">{{ $message }}</div>
@enderror
<div id="{{ $namesId }}" class="lms-document-names mb-3" hidden></div>
@error('document_names.*')
    <div class="invalid-feedback d-block">{{ $message }}</div>
@enderror

@once
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('input[type="file"][data-document-names-target]').forEach(function (input) {
                var targetId = input.getAttribute('data-document-names-target');
                var target = targetId ? document.getElementById(targetId) : null;
                if (!target) return;

                input.addEventListener('change', function () {
                    var files = Array.prototype.slice.call(input.files || []);
                    target.innerHTML = '';

                    if (!files.length) {
                        target.hidden = true;
                        return;
                    }

                    target.hidden = false;
                    files.forEach(function (file, index) {
                        var row = document.createElement('div');
                        row.className = 'mb-2';
                        var label = document.createElement('label');
                        label.className = 'form-label small mb-1';
                        label.setAttribute('for', input.id + '-name-' + index);
                        label.textContent = 'Name for ' + (file.name || ('file ' + (index + 1)));
                        var nameInput = document.createElement('input');
                        nameInput.type = 'text';
                        nameInput.className = 'form-control form-control-sm';
                        nameInput.id = input.id + '-name-' + index;
                        nameInput.name = 'document_names[' + index + ']';
                        nameInput.maxLength = 150;
                        nameInput.placeholder = 'Optional CRM name';
                        row.appendChild(label);
                        row.appendChild(nameInput);
                        target.appendChild(row);
                    });
                });
            });
        });
    </script>
@endonce
