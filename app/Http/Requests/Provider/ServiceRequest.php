<?php

namespace App\Http\Requests\Provider;

use App\Models\Service;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Adding or editing one of the provider's services.
 */
class ServiceRequest extends FormRequest
{
    /**
     * The route's role:provider middleware limits who gets here; ownership is checked by the controller.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Accept "$50" or "1,200" as typed, like the old site did.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('price'))) {
            $this->merge(['price' => preg_replace('/[^\d.]/', '', $this->input('price'))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:80'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'price' => ['required', 'numeric', 'gt:0', 'max:99999.99'],
            'duration' => ['required', 'integer', Rule::in(Service::DURATIONS)],
            'active' => ['boolean'],
            'description' => ['nullable', 'string', 'max:600'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'remove_image' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.*' => 'Please enter a title (at least 3 characters).',
            'category_id.*' => 'Please choose a category.',
            'price.*' => 'Please enter a price greater than 0 (numbers only, e.g. 50).',
            'duration.*' => 'Please choose a duration.',
            'image.max' => 'The image is too large. Please choose one under 4 MB.',
            'image.*' => 'Please choose a JPG, PNG, WebP or GIF image.',
        ];
    }
}
