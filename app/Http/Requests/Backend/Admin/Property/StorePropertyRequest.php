<?php

namespace App\Http\Requests\Backend\Admin\Property;

use App\Enums\MaintenanceResponsibility;
use App\Enums\RentalMode;
use App\Http\Requests\Concerns\ValidatesDocuments;
use App\Http\Requests\Concerns\ValidatesUkAddress;
use App\Services\Admin\PropertyDraftUploadService;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePropertyRequest extends FormRequest
{
    use ValidatesDocuments;
    use ValidatesUkAddress;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxKb = (int) config('properties.images.max_kilobytes', 5120);
        $mimes = implode(',', config('properties.images.mimes', ['jpg', 'jpeg', 'png', 'webp']));

        return array_merge([
            'name' => ['required', 'string', 'max:150'],
            'property_type_id' => ['required', 'integer', Rule::exists('property_types', 'id')->where('is_active', true)],
            'rental_mode' => ['required', Rule::enum(RentalMode::class)],
            'maintenance_responsibility' => ['nullable', Rule::enum(MaintenanceResponsibility::class)],
            'rooms' => ['nullable', 'array'],
            'rooms.*.name' => ['required_with:rooms', 'string', 'max:100'],
            'images' => ['nullable', 'array'],
            'images.*' => ['nullable', 'image', 'mimes:'.$mimes, 'max:'.$maxKb],
            'draft_token' => ['required', 'uuid'],
            'form_token' => ['required', 'uuid'],
            'remove_draft_images' => ['nullable', 'array'],
            'remove_draft_images.*' => ['string'],
            'remove_draft_documents' => ['nullable', 'array'],
            'remove_draft_documents.*' => ['string'],
        ], $this->ukAddressRules(), $this->documentRules());
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $mode = $this->input('rental_mode');

            if ($mode === RentalMode::PerRoom->value) {
                $rooms = $this->input('rooms', []);

                if (! is_array($rooms) || count($rooms) < 1) {
                    $validator->errors()->add('rooms', 'Add at least one room for per-room rental.');
                } else {
                    $names = collect($rooms)->pluck('name')->map(fn ($n) => is_string($n) ? mb_strtolower(trim($n)) : '');
                    if ($names->filter()->unique()->count() !== $names->filter()->count()) {
                        $validator->errors()->add('rooms', 'Room names must be unique on this property.');
                    }
                }
            }

            if ($mode === RentalMode::Whole->value && filled($this->input('rooms'))) {
                $validator->errors()->add('rooms', 'Rooms cannot be added when renting as a Whole Property.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->ukAddressMessages();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return array_merge($this->documentAttributes(), [
            'name' => 'property name',
            'images.*' => 'photo :position',
            'property_type_id' => 'property type',
            'rooms.*.name' => 'name of room :position',
            'rental_mode' => 'rental mode',
            'maintenance_responsibility' => 'maintenance cover',
            'address_line_1' => 'address line 1',
            'city' => 'city / town',
        ]);
    }

    protected function prepareForValidation(): void
    {
        $this->mergeNormalisedAddress();
    }

    protected function failedValidation(ValidatorContract $validator): void
    {
        $token = (string) $this->input('draft_token', '');
        $drafts = app(PropertyDraftUploadService::class);

        if ($token !== '') {
            $drafts->remove(
                $token,
                array_values(array_filter((array) $this->input('remove_draft_images', []))),
                array_values(array_filter((array) $this->input('remove_draft_documents', []))),
            );

            $images = $this->file('images');
            $documents = $this->file('documents');

            $drafts->stashFromRequest(
                $token,
                is_array($images) ? $images : ($images ? [$images] : []),
                is_array($documents) ? $documents : ($documents ? [$documents] : []),
                $validator,
            );
        }

        throw new HttpResponseException(
            redirect()
                ->back()
                ->withInput($this->except(['images', 'documents', 'remove_draft_images', 'remove_draft_documents']))
                ->withErrors($validator)
        );
    }
}
