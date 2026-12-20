<?php

namespace App\Http\Requests\Backend\Admin\Tenant;

use App\Enums\DocumentTemplateKey;
use App\Services\Admin\DocumentGenerationService;
use App\Support\OnboardingCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OnboardingStepRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check() || auth('staff')->check();
    }

    public function completing(): bool
    {
        return in_array((string) $this->input('action'), ['continue', 'complete'], true);
    }

    protected function prepareForValidation(): void
    {
        $documents = $this->input('documents');
        if (! is_array($documents)) {
            return;
        }

        foreach ($documents as $code => $document) {
            if (! is_array($document['fields'] ?? null)) {
                continue;
            }

            foreach ($document['fields'] as $key => $value) {
                if ($value === '') {
                    $documents[$code]['fields'][$key] = null;
                }
            }
        }

        $this->merge(['documents' => $documents]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $catalog = app(OnboardingCatalog::class);
        $generation = app(DocumentGenerationService::class);
        $complete = $this->completing();
        $stepNumber = (int) $this->route('step');
        $step = $catalog->step($stepNumber);
        $onboarding = $this->route('onboarding');

        $rules = [
            'action' => ['required', Rule::in(['save', 'exit', 'continue', 'previous', 'complete'])],
            'lock_version' => ['nullable', 'integer', 'min:1'],
            'target_step' => ['nullable', 'integer', 'min:1', 'max:'.$catalog->stepCount()],
            'rh10_concerns' => ['nullable', Rule::in(['yes', 'no'])],
            'rh6_no_benefit_month' => ['nullable', Rule::in(['yes', 'no'])],
            'documents' => ['nullable', 'array'],
        ];

        if (! is_array($step)) {
            return $rules;
        }

        foreach ($step['documents'] ?? [] as $definition) {
            $role = (string) ($definition['role'] ?? 'form');
            if ($role === 'guidance') {
                continue;
            }

            $code = (string) $definition['code'];
            $template = DocumentTemplateKey::tryFrom((string) $definition['key']);
            if (! $template) {
                continue;
            }

            $applicable = true;
            if ($role === 'conditional') {
                $decisionKey = (string) ($definition['decision'] ?? '');
                $decision = $this->input($decisionKey);
                if (! is_string($decision) || $decision === '') {
                    $decision = is_object($onboarding) ? ($onboarding->{$decisionKey} ?? null) : null;
                }
                $applicable = $decision === 'yes';
            }

            $documentComplete = $complete && $applicable;

            $prefix = 'documents.'.$code.'.fields';
            $rules[$prefix] = ['nullable', 'array'];

            foreach ($generation->fieldDefinitions($template) as $key => $field) {
                $type = (string) ($field['type'] ?? 'text');
                $required = $documentComplete && (bool) ($field['required'] ?? false);
                $fieldKey = $prefix.'.'.$key;

                if ($type === 'checkboxes') {
                    $rules[$fieldKey] = [$required ? 'required' : 'nullable', 'array'];
                    $allowed = array_values(array_unique(array_merge(
                        array_map('strval', array_keys($field['options'] ?? [])),
                        array_map('strval', array_values($field['options'] ?? []))
                    )));
                    $rules[$fieldKey.'.*'] = ['string', Rule::in($allowed)];

                    continue;
                }

                if ($type === 'score_row') {
                    $rules[$fieldKey] = [$required ? 'required' : 'nullable', 'array'];
                    $rules[$fieldKey.'.*'] = ['nullable', 'string', 'max:255'];

                    continue;
                }

                if ($type === 'signature') {
                    $rules[$fieldKey] = [
                        $required ? 'required' : 'nullable',
                        'string',
                        'max:400000',
                        'regex:/^data:image\/(png|jpeg|jpg);base64,/',
                    ];

                    continue;
                }

                $fieldRules = [$required ? 'required' : 'nullable', 'string'];

                if ($type === 'date' && ! $required) {
                    $fieldRules = ['nullable', 'string', 'max:32'];
                } elseif ($type === 'textarea') {
                    $fieldRules[] = 'max:10000';
                } elseif (in_array($type, ['select', 'radio'], true) && ! empty($field['options'])) {
                    $fieldRules[] = Rule::in(array_map('strval', array_keys($field['options'])));
                } else {
                    $fieldRules[] = 'max:500';
                }

                $rules[$fieldKey] = $fieldRules;
            }

            if ($code === 'RH22') {
                $maxKilobytes = (int) config('documents.max_kilobytes', 10240);
                $mimes = implode(',', config('documents.mimes', ['pdf', 'jpg', 'jpeg', 'png']));
                foreach (array_keys(app(OnboardingCatalog::class)->idDocumentItems()) as $item) {
                    $rules['documents.RH22.files.'.$item] = ['nullable', 'file', 'max:'.$maxKilobytes, 'mimes:'.$mimes];
                }
            }
        }

        return $rules;
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if (! $this->completing()) {
                return;
            }

            $catalog = app(OnboardingCatalog::class);
            $step = $catalog->step((int) $this->route('step'));
            $decision = is_array($step) ? ($step['decision'] ?? null) : null;

            if (! is_string($decision) || $decision === '') {
                return;
            }

            $value = $this->input($decision);
            $onboarding = $this->route('onboarding');
            if ((! is_string($value) || $value === '') && is_object($onboarding)) {
                $value = $onboarding->{$decision} ?? null;
            }

            if (! in_array($value, ['yes', 'no'], true)) {
                $validator->errors()->add($decision, $catalog->decisionPrompt($decision));
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        $documents = [];
        $inputDocuments = $this->input('documents', []);

        if (is_array($inputDocuments)) {
            foreach ($inputDocuments as $code => $document) {
                $documents[$code] = [
                    'fields' => is_array($document['fields'] ?? null) ? $document['fields'] : [],
                    'files' => $this->file('documents.'.$code.'.files', []) ?: [],
                ];
            }
        }

        return [
            'action' => (string) $this->validated('action'),
            'lock_version' => $this->validated('lock_version'),
            'target_step' => $this->validated('target_step'),
            'rh10_concerns' => $this->validated('rh10_concerns'),
            'rh6_no_benefit_month' => $this->validated('rh6_no_benefit_month'),
            'documents' => $documents,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'documents.*.fields.*.regex' => 'Please draw a signature in the signature box before completing this document.',
            'documents.*.fields.*.required' => 'This field is required to complete the document.',
        ];
    }
}
