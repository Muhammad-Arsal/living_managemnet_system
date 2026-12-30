<?php

namespace App\Http\Controllers\Backend\Admin;

use App\Enums\DocumentTemplateKey;
use App\Http\Controllers\Concerns\UsesBackendPanel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Admin\Tenant\GenerateDocumentRequest;
use App\Models\Tenant;
use App\Services\Admin\DocumentGenerationService;
use App\Services\Admin\TenantOnboardingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class TenantDocumentGenerationController extends Controller
{
    use UsesBackendPanel;

    public function __construct(
        private readonly DocumentGenerationService $documentGenerationService,
        private readonly TenantOnboardingService $onboardingService,
    ) {}

    public function create(Request $request, Tenant $tenant): View|Response
    {
        $templates = $this->documentGenerationService->availableTemplates();
        $selectedTemplate = DocumentTemplateKey::tryFrom((string) $request->query('template', ''));
        $requestedEntry = $request->query('entry');
        $selectedEntry = $this->documentGenerationService->resolveSelectionEntry(
            $selectedTemplate,
            is_string($requestedEntry) ? $requestedEntry : null
        );

        $context = $this->documentGenerationService->resolveTenancyContext(
            $tenant,
            $request->integer('tenancy_id') ?: null
        );

        $resolved = $selectedTemplate
            ? $this->documentGenerationService->resolveFields(
                $selectedTemplate,
                $tenant,
                $context['property'],
                $context['tenancy']
            )
            : ['values' => [], 'meta' => []];

        $fieldValues = old('fields', $resolved['values']);

        $data = [
            'tenant' => $tenant,
            'templates' => $templates,
            'selectedTemplate' => $selectedTemplate,
            'selectedEntry' => $selectedEntry,
            'tenancies' => $context['tenancies'],
            'selectedTenancy' => $context['tenancy'],
            'property' => $context['property'],
            'fieldValues' => $fieldValues,
            'fieldMeta' => $resolved['meta'],
            'includeSignatureChecked' => old('template') !== null
                ? (bool) old('include_signature')
                : $selectedTemplate !== null && $this->documentGenerationService->includesSignatureByDefault($selectedTemplate, $tenant),
        ];

        if ($request->boolean('partial')) {
            return response()
                ->view('backend::admin.tenants.documents.partials.generate-workspace', $data)
                ->header('Cache-Control', 'no-store');
        }

        return view('backend::admin.tenants.documents.generate', $data);
    }

    public function preview(GenerateDocumentRequest $request, Tenant $tenant): Response
    {
        $template = DocumentTemplateKey::from($request->validated('template'));
        $fields = $template->isStatic()
            ? []
            : $this->documentGenerationService->mergeFieldValues(
                $template,
                $request->validated('fields') ?? []
            );
        $fields = $this->withResidentPhoto($tenant, $template, $request, $fields);

        $html = $this->documentGenerationService->renderHtml(
            $template,
            $fields,
            $tenant,
            $request->boolean('include_signature')
        );

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function store(GenerateDocumentRequest $request, Tenant $tenant): RedirectResponse
    {
        $template = DocumentTemplateKey::from($request->validated('template'));
        $fields = $template->isStatic()
            ? []
            : $this->documentGenerationService->mergeFieldValues(
                $template,
                $request->validated('fields') ?? []
            );
        $fields = $this->withResidentPhoto($tenant, $template, $request, $fields);

        try {
            $document = $this->documentGenerationService->generateAndStore(
                $tenant,
                $template,
                $fields,
                $request->boolean('include_signature')
            );
        } catch (\Throwable $exception) {
            report($exception);

            return back()
                ->withInput()
                ->with('error', 'Document generation failed. Please review the fields and try again.');
        }

        return redirect()
            ->route($this->panelRouteName('tenants.edit'), ['tenant' => $tenant, 'tab' => 'documents'])
            ->with('success', $document->original_name.' was generated and saved to this tenant.');
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    private function withResidentPhoto(Tenant $tenant, DocumentTemplateKey $template, GenerateDocumentRequest $request, array $fields): array
    {
        $fields = $this->documentGenerationService->applyUploadedFileFields(
            $template,
            $fields,
            $request->file('fields', []) ?: [],
        );

        if ($template === DocumentTemplateKey::MissingPersonForm && empty($fields['resident_photo'])) {
            $fields['resident_photo'] = $this->onboardingService->missingPersonPhotoDataUri($tenant) ?? '';
        }

        return $fields;
    }
}
