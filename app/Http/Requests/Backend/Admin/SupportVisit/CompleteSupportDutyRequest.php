<?php

namespace App\Http\Requests\Backend\Admin\SupportVisit;

use App\Enums\SupportDutyType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CompleteSupportDutyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxKilobytes = (int) config('documents.max_kilobytes', 10240);
        $mimes = implode(',', config('documents.mimes', ['pdf', 'jpg', 'jpeg', 'png']));

        return [
            'completed_on' => ['nullable', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'document' => ['nullable', 'file', 'max:'.$maxKilobytes, 'mimes:'.$mimes],
            'document_id' => ['nullable', 'integer', 'exists:documents,id'],
            'rh9_file' => ['nullable', 'file', 'max:'.$maxKilobytes, 'mimes:'.$mimes],
            'rh10_file' => ['nullable', 'file', 'max:'.$maxKilobytes, 'mimes:'.$mimes],
            'rh9_document_id' => ['nullable', 'integer', 'exists:documents,id'],
            'rh10_document_id' => ['nullable', 'integer', 'exists:documents,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $type = SupportDutyType::tryFrom((string) $this->route('duty'));

            if ($type === null) {
                $validator->errors()->add('duty', 'Choose a valid support duty.');

                return;
            }

            if ($type === SupportDutyType::RiskAssessmentReview) {
                if (! $this->hasFile('rh9_file') && ! $this->filled('rh9_document_id')) {
                    $validator->errors()->add('rh9_file', 'Upload the RH9 risk assessment, or choose one already saved.');
                }
                if (! $this->hasFile('rh10_file') && ! $this->filled('rh10_document_id')) {
                    $validator->errors()->add('rh10_file', 'Upload the RH10 staff risk assessment, or choose one already saved.');
                }

                return;
            }

            if (! $this->hasFile('document') && ! $this->filled('document_id')) {
                $validator->errors()->add('document', 'Upload the '.$type->referenceCode().' document, or choose one already saved.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'completed_on' => 'saved date',
            'document' => 'document',
            'document_id' => 'saved document',
            'rh9_file' => 'RH9 document',
            'rh10_file' => 'RH10 document',
        ];
    }
}
