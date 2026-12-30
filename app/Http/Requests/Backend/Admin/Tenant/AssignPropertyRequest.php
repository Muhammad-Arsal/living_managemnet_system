<?php

namespace App\Http\Requests\Backend\Admin\Tenant;

use App\Enums\RentalMode;
use App\Models\Property;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AssignPropertyRequest extends FormRequest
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
        return [
            'property_id' => ['required', 'integer', 'exists:properties,id'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'started_on' => ['required', 'date'],
            'visits_per_week' => ['nullable', 'integer', 'min:0', 'max:7'],
            'housing_checks_per_week' => ['nullable', 'integer', 'min:0', 'max:7'],
            'support_staff_id' => ['required', 'integer', 'exists:staff,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'property_id' => 'property',
            'room_id' => 'room',
            'started_on' => 'move-in date',
            'visits_per_week' => 'support sessions per week',
            'housing_checks_per_week' => 'housing management checks per week',
            'support_staff_id' => 'support worker',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'property_id.required' => 'Property is required.',
            'room_id.required' => 'Room is required.',
            'started_on.required' => 'Move-in date is required.',
            'support_staff_id.required' => 'Choose a support worker.',
            'started_on.date' => 'Enter a valid move-in date.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $propertyId = $this->integer('property_id');

            if ($propertyId < 1) {
                return;
            }

            $property = Property::query()->find($propertyId);

            if ($property === null) {
                return;
            }

            if ($property->rental_mode === RentalMode::PerRoom) {
                if (! $this->filled('room_id')) {
                    $validator->errors()->add('room_id', 'Room is required.');

                    return;
                }

                $roomBelongs = $property->rooms()->whereKey($this->integer('room_id'))->exists();

                if (! $roomBelongs) {
                    $validator->errors()->add('room_id', 'Choose a room that belongs to this property.');
                }
            }

            if ($property->rental_mode === RentalMode::Whole && $this->filled('room_id')) {
                $validator->errors()->add('room_id', 'This property is rented as a whole, so a room is not used.');
            }
        });
    }
}
