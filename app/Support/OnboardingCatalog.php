<?php

namespace App\Support;

use App\Enums\DocumentTemplateKey;
use App\Services\Admin\DocumentGenerationService;

class OnboardingCatalog
{
    /**
     * @return list<array<string, mixed>>
     */
    public function steps(): array
    {
        $steps = config('onboarding.steps', []);

        return is_array($steps) ? array_values($steps) : [];
    }

    public function stepCount(): int
    {
        return count($this->steps());
    }

    /**
     * @return array<string, mixed>|null
     */
    public function step(int $number): ?array
    {
        foreach ($this->steps() as $step) {
            if ((int) ($step['number'] ?? 0) === $number) {
                return $step;
            }
        }

        return null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function documents(): array
    {
        $documents = [];

        foreach ($this->steps() as $step) {
            foreach ($step['documents'] ?? [] as $document) {
                if (! is_array($document)) {
                    continue;
                }

                $document['step_number'] = (int) $step['number'];
                $document['step_name'] = (string) ($step['name'] ?? '');
                $documents[] = $document;
            }
        }

        return $documents;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function documentByCode(string $code): ?array
    {
        foreach ($this->documents() as $document) {
            if (($document['code'] ?? '') === $code) {
                return $document;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function documentByTemplate(string $templateKey): ?array
    {
        foreach ($this->documents() as $document) {
            if (($document['key'] ?? '') === $templateKey) {
                return $document;
            }
        }

        return null;
    }

    public function templateKey(string $code): ?DocumentTemplateKey
    {
        $document = $this->documentByCode($code);
        $key = is_array($document) ? ($document['key'] ?? null) : null;

        return is_string($key) ? DocumentTemplateKey::tryFrom($key) : null;
    }

    /**
     * @return array<string, array<string, string>>
     */
    public function decisions(): array
    {
        $decisions = config('onboarding.decisions', []);

        return is_array($decisions) ? $decisions : [];
    }

    public function decisionPrompt(string $key): string
    {
        return (string) ($this->decisions()[$key]['prompt'] ?? '');
    }

    public function decisionHelp(string $key): string
    {
        return (string) ($this->decisions()[$key]['help'] ?? '');
    }

    public function templateVersion(): string
    {
        return (string) config('onboarding.template_version', '1.0');
    }

    /**
     * @return array<string, string>
     */
    public function idDocumentItems(): array
    {
        $items = config('onboarding.id_document_items', []);

        return is_array($items) ? $items : [];
    }

    public function guidancePdfPath(): string
    {
        return (string) config('onboarding.rh8_guidance_pdf');
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function isTenantSignatureKey(string $key): bool
    {
        $staffKeys = [
            'support_worker_signature',
            'provider_signature',
            'completer_signature',
            'referrer_signature',
            'manager_signature',
        ];

        if (in_array($key, $staffKeys, true)) {
            return false;
        }

        return $key === 'signature' || str_ends_with($key, '_signature');
    }

    public function documentUsesTenantSignature(string $code, ?DocumentTemplateKey $template = null): bool
    {
        $template ??= $this->templateKey($code);

        if ($template === null) {
            return false;
        }

        $definitions = app(DocumentGenerationService::class)->fieldDefinitions($template)
            + $this->signatureFields($code);

        foreach ($definitions as $key => $definition) {
            if (($definition['type'] ?? '') === 'signature' && $this->isTenantSignatureKey((string) $key)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function signatureFields(string $code): array
    {
        $fields = [];
        $configured = config('onboarding.signatures.'.$code, []);

        if (is_array($configured)) {
            foreach ($configured as $key => $label) {
                $fields[(string) $key] = [
                    'label' => (string) $label,
                    'type' => 'signature',
                    'source' => null,
                    'required' => true,
                ];
            }
        }

        if ($code === 'RH11') {
            foreach (['short', 'medium', 'long'] as $term) {
                for ($i = 1; $i <= 4; $i++) {
                    $fields[$term.'_'.$i.'_signature'] = [
                        'label' => strtoupper($term).' TERM goal '.$i.' Resident signature',
                        'type' => 'signature',
                        'source' => null,
                        'required' => false,
                        'required_when' => $term.'_'.$i.'_goal',
                    ];
                }
            }
        }

        if ($code === 'RH19') {
            $statements = config('document-templates.templates.knowing_your_rights.fields.statements.options', []);
            if (is_array($statements)) {
                foreach ($statements as $key => $label) {
                    $fields['statement_'.$key.'_signature'] = [
                        'label' => 'Resident Signature — '.$label,
                        'type' => 'signature',
                        'source' => null,
                        'required' => false,
                        'required_when_checked' => ['statements', (string) $key],
                    ];
                }
            }
        }

        return $fields;
    }
}
