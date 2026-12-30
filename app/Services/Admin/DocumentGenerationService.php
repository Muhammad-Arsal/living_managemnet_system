<?php

namespace App\Services\Admin;

use App\Enums\DocumentTemplateKey;
use App\Enums\SiteSettingKey;
use App\Models\Document;
use App\Models\Property;
use App\Models\SiteSetting;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Support\OnboardingCatalog;
use App\Support\StaffSigner;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class DocumentGenerationService
{
    private const STAFF_NAME_KEYS = ['support_worker_name', 'support_worker', 'completed_by', 'provider_signatory_name'];

    private const SIGNING_DATE_KEYS = ['date_of_completion', 'date_completed', 'dated', 'provider_dated_2', 'assessment_date', 'authorisation_date', 'date'];

    public function __construct(
        private readonly DocumentService $documentService,
        private readonly OnboardingCatalog $catalog,
    ) {}

    /**
     * Picker rows in onboarding-flow order, with visual dividers between groups.
     *
     * @return list<array{type: 'divider'}|array{type: 'template', key: DocumentTemplateKey, entry: string, label: string, description: string, icon: string, static: bool}>
     */
    public function availableTemplates(): array
    {
        $items = [];

        foreach (DocumentTemplateKey::selectionCatalog() as $row) {
            if ($row['type'] === 'divider') {
                $items[] = ['type' => 'divider'];

                continue;
            }

            $key = $row['key'];
            $items[] = [
                'type' => 'template',
                'key' => $key,
                'entry' => $row['entry'],
                'label' => $row['label'],
                'description' => $row['description'],
                'icon' => $key->icon(),
                'static' => $key->isStatic(),
            ];
        }

        return $items;
    }

    public function resolveSelectionEntry(?DocumentTemplateKey $template, ?string $entry): ?string
    {
        if (! $template) {
            return null;
        }

        $matches = [];

        foreach (DocumentTemplateKey::selectionCatalog() as $row) {
            if ($row['type'] !== 'template' || $row['key'] !== $template) {
                continue;
            }

            $matches[] = $row['entry'];
        }

        if ($matches === []) {
            return null;
        }

        if (is_string($entry) && in_array($entry, $matches, true)) {
            return $entry;
        }

        return $matches[0];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function fieldDefinitions(DocumentTemplateKey $template): array
    {
        $fields = config('document-templates.templates.'.$template->value.'.fields');

        if (! is_array($fields)) {
            throw ValidationException::withMessages([
                'template' => 'Unknown document template.',
            ]);
        }

        if ($fields === [] && ! $template->isStatic()) {
            throw ValidationException::withMessages([
                'template' => 'Unknown document template.',
            ]);
        }

        foreach ($fields as $key => $definition) {
            if (! is_array($definition)) {
                continue;
            }

            if ($this->isSignatureFieldKey((string) $key) || ($definition['type'] ?? null) === 'signature') {
                $fields[$key]['type'] = 'signature';
                $fields[$key]['required'] = true;
            }
        }

        return $fields;
    }

    public function isSignatureFieldKey(string $key): bool
    {
        return $key === 'signature' || str_ends_with($key, '_signature');
    }

    /**
     * @return array{values: array<string, mixed>, meta: array<string, array<string, mixed>>}
     */
    public function resolveFields(DocumentTemplateKey $template, Tenant $tenant, ?Property $property = null, ?Tenancy $tenancy = null): array
    {
        $definitions = $this->fieldDefinitions($template);
        $context = $this->buildContext($tenant, $property, $tenancy);

        $headings = $this->fieldHeadings($template, $definitions);
        $optionHeadings = config('document-headings.'.$template->value.'.options', []);

        $values = [];
        $meta = [];

        foreach ($definitions as $key => $definition) {
            $type = (string) ($definition['type'] ?? 'text');
            $source = $definition['source'] ?? null;
            $required = (bool) ($definition['required'] ?? false);
            $columns = is_array($definition['columns'] ?? null) ? $definition['columns'] : [];

            if ($type === 'checkboxes') {
                $default = is_array($definition['default'] ?? null) ? $definition['default'] : [];
                $value = $default;
                $filled = $value !== [];
            } elseif ($type === 'file') {
                $value = '';
                $filled = false;
            } elseif ($type === 'score_row') {
                $value = [];
                foreach (array_keys($columns) as $column) {
                    $value[$column] = '';
                }
                $filled = false;
            } else {
                $default = (string) ($definition['default'] ?? '');
                $resolved = $source ? $this->resolveSource($source, $context) : '';
                $value = $resolved !== '' ? $resolved : $default;
                if ($value === '' && in_array($key, self::STAFF_NAME_KEYS, true)) {
                    $value = StaffSigner::name();
                }
                $filled = $value !== '';
            }

            if ($filled) {
                $status = $source ? 'prefilled' : 'editable';
            } else {
                $status = $required ? 'missing' : 'editable';
            }

            $values[$key] = $value;
            $meta[$key] = [
                'label' => (string) $definition['label'],
                'type' => $type,
                'required' => $required,
                'status' => $status,
                'source_label' => $this->sourceLabel(is_string($source) ? $source : null),
                'options' => is_array($definition['options'] ?? null) ? $definition['options'] : [],
                'columns' => $columns,
                'heading' => $headings[$key]['heading'] ?? null,
                'subheading' => $headings[$key]['subheading'] ?? null,
                'option_headings' => $optionHeadings[$key] ?? [],
                'tenant_line' => $type === 'signature' && $this->catalog->isTenantSignatureKey((string) $key),
            ];
        }

        return compact('values', 'meta');
    }

    /**
     * Section headings keyed by the first field of each section.
     *
     * @param  array<string, array<string, mixed>>  $definitions
     * @return array<string, array{heading?: string, subheading?: string}>
     */
    private function fieldHeadings(DocumentTemplateKey $template, array $definitions): array
    {
        $headings = array_map(
            static fn (string|array $heading): array => is_array($heading) ? $heading : ['heading' => $heading],
            config('document-headings.'.$template->value.'.fields', [])
        );

        $currentSection = null;
        foreach ($definitions as $key => $definition) {
            $section = $definition['section'] ?? null;
            if ($section !== null && $section !== $currentSection) {
                $headings[$key] ??= ['heading' => $section];
            }
            $currentSection = $section;
        }

        return $headings;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function mergeFieldValues(DocumentTemplateKey $template, array $input): array
    {
        $definitions = $this->fieldDefinitions($template);
        $merged = [];

        foreach ($definitions as $key => $definition) {
            $type = (string) ($definition['type'] ?? 'text');
            $raw = $input[$key] ?? ($definition['default'] ?? ($type === 'checkboxes' ? [] : ''));

            if ($type === 'checkboxes') {
                $allowed = array_values(array_unique(array_merge(
                    array_map('strval', array_keys($definition['options'] ?? [])),
                    array_map('strval', array_values($definition['options'] ?? []))
                )));
                $selected = is_array($raw) ? $raw : [];
                $merged[$key] = array_values(array_filter(
                    array_map(static fn ($value) => trim((string) $value), $selected),
                    static fn (string $value) => $value !== '' && in_array($value, $allowed, true)
                ));

                continue;
            }

            if ($type === 'file') {
                $merged[$key] = is_string($raw) ? trim($raw) : '';

                continue;
            }

            if ($type === 'score_row') {
                $columns = array_keys($definition['columns'] ?? [
                    'initial' => 'Initial Score',
                    'm3' => '3 Month Review',
                    'm6' => '6 Month Review',
                    'm9' => '9 Month Review',
                    'm12' => '12 Month Review',
                ]);
                $row = is_array($raw) ? $raw : [];
                $merged[$key] = [];
                foreach ($columns as $column) {
                    $cell = $row[$column] ?? '';
                    $merged[$key][$column] = is_scalar($cell) ? trim((string) $cell) : '';
                }

                continue;
            }

            $merged[$key] = is_scalar($raw) ? trim((string) $raw) : '';
        }

        return $merged;
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    public function presentFields(DocumentTemplateKey $template, array $fields): array
    {
        $definitions = $this->fieldDefinitions($template);

        foreach ($definitions as $key => $definition) {
            $type = (string) ($definition['type'] ?? 'text');

            if ($type === 'date') {
                $value = $fields[$key] ?? '';
                if (! is_string($value) || $value === '') {
                    continue;
                }

                try {
                    $fields[$key] = Carbon::parse($value)->format('d M Y');
                } catch (\Throwable) {
                    // Keep raw value.
                }
            }

            if (in_array($type, ['radio', 'select'], true) && isset($definition['options']) && is_string($fields[$key] ?? null)) {
                $fields[$key.'_label'] = $definition['options'][$fields[$key]] ?? $fields[$key];
            }

            if ($type === 'file' && is_string($fields[$key] ?? null) && $fields[$key] !== '' && ! str_starts_with($fields[$key], 'data:image')) {
                $fields[$key] = $this->storedImageDataUri($fields[$key]) ?? $fields[$key];
            }
        }

        return $fields;
    }

    /**
     * @param  array<string, mixed>  $fields
     * @param  array<string, mixed>  $files
     * @return array<string, mixed>
     */
    public function applyUploadedFileFields(DocumentTemplateKey $template, array $fields, array $files): array
    {
        foreach ($this->fieldDefinitions($template) as $key => $definition) {
            if (($definition['type'] ?? '') !== 'file') {
                continue;
            }

            $file = $files[$key] ?? null;
            if ($file instanceof UploadedFile && $file->isValid()) {
                $fields[$key] = $this->uploadedImageDataUri($file);
            } elseif (! is_string($fields[$key] ?? null) || ! str_starts_with((string) $fields[$key], 'data:image')) {
                $fields[$key] = $this->storedImageDataUri(is_string($fields[$key] ?? null) ? $fields[$key] : null) ?? '';
            }
        }

        return $fields;
    }

    public function uploadedImageDataUri(UploadedFile $file): string
    {
        $mime = $file->getMimeType() ?: $file->getClientMimeType() ?: 'image/jpeg';
        $contents = file_get_contents($file->getRealPath() ?: $file->getPathname());

        if (! is_string($contents) || $contents === '') {
            return '';
        }

        return 'data:'.$mime.';base64,'.base64_encode($contents);
    }

    public function storedImageDataUri(?string $path, ?string $disk = null): ?string
    {
        if (! is_string($path) || $path === '') {
            return null;
        }

        if (str_starts_with($path, 'data:image')) {
            return $path;
        }

        $storage = Storage::disk($disk ?: (string) config('documents.disk', 'local'));
        if (! $storage->exists($path)) {
            return null;
        }

        $contents = $storage->get($path);
        if (! is_string($contents) || $contents === '') {
            return null;
        }

        $mime = $storage->mimeType($path) ?: 'image/jpeg';

        return 'data:'.$mime.';base64,'.base64_encode($contents);
    }

    /**
     * @return list<string>
     */
    public function introParagraphs(DocumentTemplateKey $template): array
    {
        $intro = config('document-headings.'.$template->value.'.intro', []);

        return is_array($intro) ? array_values(array_filter(array_map('strval', $intro))) : [];
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    public function renderHtml(
        DocumentTemplateKey $template,
        array $fields,
        ?Tenant $tenant = null,
        bool $includeSignature = false,
    ): string {
        $signatureDataUri = $includeSignature ? $tenant?->signatureDataUri() : null;

        if (is_string($signatureDataUri) && $signatureDataUri !== '') {
            $fields = $this->fillTenantSignatureLines($template, $fields, $signatureDataUri);
        }

        $signatureReady = $includeSignature && is_string($signatureDataUri) && $signatureDataUri !== '';

        $fields = $this->fillStaffNames($template, $fields);

        $staffSigner = StaffSigner::current();
        $staffLineFilled = false;
        $staffCaption = '';
        if ($staffSigner !== null) {
            [$fields, $staffLineFilled] = $this->fillStaffSignatureLines($template, $fields, $staffSigner['signature']);
            $staffCaption = $this->staffCaption($template, $fields, $staffSigner);
        }

        return view($template->view(), [
            'fields' => $this->presentFields($template, $fields),
            'definitions' => $this->fieldDefinitions($template),
            'template' => $template,
            // RH5 already prints the resident signature on the Word form line.
            'includeSignature' => $signatureReady && $template !== DocumentTemplateKey::MissingPersonForm,
            'signatureDataUri' => $signatureDataUri,
            'staffSigner' => $staffSigner,
            'staffCaption' => $staffCaption,
            // Forms without their own staff line get the signature at the bottom.
            'appendStaffSignature' => $staffSigner !== null && ! $staffLineFilled && ! $this->isLetter($template),
        ])->render();
    }

    public function includesSignatureByDefault(DocumentTemplateKey $template, Tenant $tenant): bool
    {
        return $template->carriesTenantSignature() && $tenant->hasSignature();
    }

    /**
     * Put the tenant's saved signature on their own empty signature lines.
     *
     * Support plan goal lines stay blank because each one is signed when that goal is reached.
     *
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    private function fillTenantSignatureLines(DocumentTemplateKey $template, array $fields, string $signatureDataUri): array
    {
        $definitions = $this->fieldDefinitions($template) + $this->catalog->signatureFields((string) $template->rhCode());

        foreach ($definitions as $key => $definition) {
            if (($definition['type'] ?? null) !== 'signature'
                || ! $this->catalog->isTenantSignatureKey((string) $key)
                || filled($fields[$key] ?? null)
                || isset($definition['required_when'])) {
                continue;
            }

            if (isset($definition['required_when_checked'])) {
                [$group, $option] = $definition['required_when_checked'];
                $checked = is_array($fields[$group] ?? null) ? array_map('strval', $fields[$group]) : [];

                if (! in_array($option, $checked, true)) {
                    continue;
                }
            }

            $fields[$key] = $signatureDataUri;
        }

        return $fields;
    }

    /**
     * Write the signed-in user's name into the form's own empty name boxes.
     *
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    private function fillStaffNames(DocumentTemplateKey $template, array $fields): array
    {
        $name = StaffSigner::name();
        if ($name === '') {
            return $fields;
        }

        foreach ($this->fieldDefinitions($template) as $key => $definition) {
            if (in_array($key, self::STAFF_NAME_KEYS, true) && blank($fields[$key] ?? null)) {
                $fields[$key] = $name;
            }

            // Log tables carry a name column; only rows that were used get one.
            $row = $fields[$key] ?? null;
            if (isset($definition['columns']['support_worker_name']) && is_array($row)
                && array_filter($row) !== [] && blank($row['support_worker_name'] ?? null)) {
                $fields[$key]['support_worker_name'] = $name;
            }
        }

        if ($template === DocumentTemplateKey::ExcludedLicenseAgreement && StaffSigner::current() !== null) {
            foreach (['provider_dated_1', 'provider_dated_2'] as $key) {
                if (blank($fields[$key] ?? null)) {
                    $fields[$key] = now()->toDateString();
                }
            }
        }

        return $fields;
    }

    /**
     * Only what the form has no box for is printed under the signature.
     *
     * @param  array<string, mixed>  $fields
     * @param  array{signature: string, name: string, date: string}  $signer
     */
    private function staffCaption(DocumentTemplateKey $template, array $fields, array $signer): string
    {
        $defined = array_keys($this->fieldDefinitions($template));
        $value = static fn (string $key): mixed => in_array($key, $defined, true) ? ($fields[$key] ?? null) : null;

        $named = collect(self::STAFF_NAME_KEYS)->contains(fn (string $key) => $value($key) === $signer['name']);
        $dated = collect(self::SIGNING_DATE_KEYS)->contains(fn (string $key) => filled($value($key)));

        return implode(' · ', array_filter([
            $named ? null : $signer['name'],
            $dated ? null : $signer['date'],
        ]));
    }

    /** Letters are signed in the sign-off, above the sender's name. */
    private function isLetter(DocumentTemplateKey $template): bool
    {
        return in_array($template, [
            DocumentTemplateKey::MissedMeetingLetter,
            DocumentTemplateKey::WarningLetter,
            DocumentTemplateKey::FinalWarning,
        ], true);
    }

    /**
     * Put the completing staff member's signature on the form's own staff lines.
     *
     * RH6 "completer" is only for someone helping the claimant, so it is left alone.
     *
     * @param  array<string, mixed>  $fields
     * @return array{0: array<string, mixed>, 1: bool} Fields, and whether a staff line is signed.
     */
    private function fillStaffSignatureLines(DocumentTemplateKey $template, array $fields, string $signature): array
    {
        $keys = ['support_worker_signature', 'provider_signature', 'manager_signature'];
        if ($template !== DocumentTemplateKey::NilIncomeForm) {
            $keys[] = 'completer_signature';
        }

        $definitions = $this->fieldDefinitions($template) + $this->catalog->signatureFields((string) $template->rhCode());
        $signed = false;

        foreach (array_intersect($keys, array_keys($definitions)) as $key) {
            if (blank($fields[$key] ?? null)) {
                $fields[$key] = $signature;
            }
            $signed = true;
        }

        return [$fields, $signed];
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    public function generatePdf(
        DocumentTemplateKey $template,
        array $fields,
        ?Tenant $tenant = null,
        bool $includeSignature = false,
    ): string {
        return Pdf::loadHTML($this->renderHtml($template, $fields, $tenant, $includeSignature))
            ->setPaper('a4')
            ->output();
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    public function generateAndStore(
        Tenant $tenant,
        DocumentTemplateKey $template,
        array $fields,
        bool $includeSignature = false,
    ): Document {
        $pdf = $this->generatePdf($template, $fields, $tenant, $includeSignature);
        $originalName = $this->buildFilename($template, $tenant);

        return $this->documentService->storeGenerated($tenant, $pdf, $originalName, 'application/pdf', [
            'template_key' => $template->value,
            'reference_code' => $template->rhCode(),
        ]);
    }

    /**
     * @return Collection<int, Tenancy>
     */
    public function tenanciesForTenant(Tenant $tenant): Collection
    {
        return $tenant->tenancies()
            ->with(['property', 'room'])
            ->orderByDesc('started_on')
            ->get();
    }

    public function resolveTenancyContext(Tenant $tenant, ?int $tenancyId = null): array
    {
        $tenancies = $this->tenanciesForTenant($tenant);

        $tenancy = null;
        if ($tenancyId) {
            $tenancy = $tenancies->firstWhere('id', $tenancyId);
        }

        if (! $tenancy) {
            $tenancy = $tenancies->first(fn (Tenancy $item) => $item->ended_on === null) ?? $tenancies->first();
        }

        return [
            'tenancies' => $tenancies,
            'tenancy' => $tenancy,
            'property' => $tenancy?->property,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildContext(Tenant $tenant, ?Property $property, ?Tenancy $tenancy): array
    {
        return [
            'property' => $property,
            'tenant' => $tenant,
            'tenancy' => $tenancy,
            'site_name' => (string) SiteSetting::getValue(SiteSettingKey::SiteName->value, ''),
            'site_phone' => (string) SiteSetting::getValue(SiteSettingKey::Phone->value, ''),
            'bank_account_name' => (string) SiteSetting::getValue(SiteSettingKey::BankAccountName->value, ''),
            'bank_sort_code' => (string) SiteSetting::getValue(SiteSettingKey::BankSortCode->value, ''),
            'bank_account_number' => (string) SiteSetting::getValue(SiteSettingKey::BankAccountNumber->value, ''),
            'today' => Carbon::today()->format('Y-m-d'),
        ];
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function resolveSource(string $source, array $context): string
    {
        /** @var ?Property $property */
        $property = $context['property'];

        return match ($source) {
            'today' => (string) $context['today'],
            'site_name' => (string) $context['site_name'],
            'site_phone' => (string) $context['site_phone'],
            'bank_account_name', 'bank_sort_code', 'bank_account_number' => (string) $context[$source],
            'tenant.full_name' => (string) ($context['tenant']?->full_name ?? ''),
            'tenant.first_name' => (string) ($context['tenant']?->first_name ?? ''),
            'tenant.last_name' => (string) ($context['tenant']?->last_name ?? ''),
            'tenant.email' => (string) ($context['tenant']?->email ?? ''),
            'tenant.mobile_number' => (string) ($context['tenant']?->mobile_number ?? ''),
            'tenant.date_of_birth' => $context['tenant']?->date_of_birth
                ? $context['tenant']->date_of_birth->format('Y-m-d')
                : '',
            'tenant.national_insurance_number' => (string) ($context['tenant']?->national_insurance_number ?? ''),
            'tenancy.location_label' => $context['tenancy']?->locationLabel() ?? '',
            'property.formatted_address' => $property ? $property->formattedAddress() : '',
            'property.postcode' => (string) ($property?->postcode ?? ''),
            'property.name' => (string) ($property?->name ?? ''),
            'tenancy.started_on' => $context['tenancy']?->started_on
                ? $context['tenancy']->started_on->format('Y-m-d')
                : '',
            default => '',
        };
    }

    private function sourceLabel(?string $source): ?string
    {
        if ($source === null || $source === '') {
            return null;
        }

        return match ($source) {
            'today' => 'Today',
            'site_name', 'site_phone', 'bank_account_name', 'bank_sort_code', 'bank_account_number' => 'Site settings',
            'tenant.full_name', 'tenant.first_name', 'tenant.last_name', 'tenant.email', 'tenant.mobile_number', 'tenant.date_of_birth', 'tenant.national_insurance_number' => 'Tenant record',
            'property.formatted_address', 'property.postcode', 'property.name' => 'Property record',
            'tenancy.started_on', 'tenancy.location_label' => 'Tenancy record',
            default => 'System',
        };
    }

    public function filenameFor(DocumentTemplateKey $template, Tenant $tenant): string
    {
        return $this->buildFilename($template, $tenant);
    }

    private function buildFilename(DocumentTemplateKey $template, Tenant $tenant): string
    {
        $safe = preg_replace('/[^A-Za-z0-9\-]+/', '-', $tenant->full_name) ?: 'resident';

        return implode('-', [
            $template->filenamePrefix(),
            trim($safe, '-'),
            Carbon::now()->format('Y-m-d-His'),
        ]).'.pdf';
    }
}
