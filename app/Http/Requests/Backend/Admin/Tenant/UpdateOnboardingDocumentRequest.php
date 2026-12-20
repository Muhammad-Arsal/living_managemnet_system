<?php

namespace App\Http\Requests\Backend\Admin\Tenant;

use App\Enums\DocumentTemplateKey;
use App\Models\Document;
use App\Services\Admin\DocumentGenerationService;
use App\Support\OnboardingCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOnboardingDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check() || auth('staff')->check();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $document = $this->route('document');
        $template = $document instanceof Document
            ? DocumentTemplateKey::tryFrom((string) $document->template_key)
            : null;

        $rules = [
            'fields' => ['required', 'array'],
        ];

        if (! $template) {
            return $rules;
        }

        $generation = app(DocumentGenerationService::class);

        foreach ($generation->fieldDefinitions($template) as $key => $field) {
            $type = (string) ($field['type'] ?? 'text');
            $required = (bool) ($field['required'] ?? false);

            if ($type === 'checkboxes') {
                $rules['fields.'.$key] = [$required ? 'required' : 'nullable', 'array'];
                $allowed = array_values(array_unique(array_merge(
                    array_map('strval', array_keys($field['options'] ?? [])),
                    array_map('strval', array_values($field['options'] ?? []))
                )));
                $rules['fields.'.$key.'.*'] = ['string', Rule::in($allowed)];

                continue;
            }

            if ($type === 'score_row') {
                $rules['fields.'.$key] = [$required ? 'required' : 'nullable', 'array'];
                $rules['fields.'.$key.'.*'] = ['nullable', 'string', 'max:255'];

                continue;
            }

            if ($type === 'signature') {
                $rules['fields.'.$key] = [
                    $required ? 'required' : 'nullable',
                    'string',
                    'max:400000',
                    'regex:/^data:image\/(png|jpeg|jpg);base64,/',
                ];

                continue;
            }

            $fieldRules = [$required ? 'required' : 'nullable', 'string'];

            if ($type === 'textarea') {
                $fieldRules[] = 'max:10000';
            } elseif (in_array($type, ['select', 'radio'], true) && ! empty($field['options'])) {
                $fieldRules[] = Rule::in(array_map('strval', array_keys($field['options'])));
            } else {
                $fieldRules[] = 'max:500';
            }

            $rules['fields.'.$key] = $fieldRules;
        }

        if ($document instanceof Document && $document->reference_code === 'RH22') {
            $maxKilobytes = (int) config('documents.max_kilobytes', 10240);
            $mimes = implode(',', config('documents.mimes', ['pdf', 'jpg', 'jpeg', 'png']));
            foreach (array_keys(app(OnboardingCatalog::class)->idDocumentItems()) as $item) {
                $rules['files.'.$item] = ['nullable', 'file', 'max:'.$maxKilobytes, 'mimes:'.$mimes];
            }
        }

        return $rules;
    }
}
