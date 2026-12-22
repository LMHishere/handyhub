<?php

namespace App\Http\Requests\Provider;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Weekly working days and hours.
 */
class AvailabilityRequest extends FormRequest
{
    /**
     * Slot lengths a provider can choose, in minutes.
     *
     * @var list<int>
     */
    public const SLOT_MINUTES = [30, 60, 90, 120];

    /**
     * The route's role:provider middleware limits who gets here.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'days' => ['nullable', 'array'],
            'days.*' => ['integer', 'between:0,6', 'distinct'],
            'start' => ['required', 'date_format:H:i'],
            'end' => ['required', 'date_format:H:i', 'after:start'],
            'slot_minutes' => ['required', 'integer', 'in:'.implode(',', self::SLOT_MINUTES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'start.*' => 'Please enter a start time.',
            'end.after' => 'End time must be after start time.',
            'end.*' => 'Please enter an end time.',
            'slot_minutes.*' => 'Please choose a slot length.',
            'days.*' => 'Please choose working days from the list.',
        ];
    }
}
