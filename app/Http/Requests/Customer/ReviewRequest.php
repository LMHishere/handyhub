<?php

namespace App\Http\Requests\Customer;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A customer's star rating and comment, when leaving or editing a review.
 */
class ReviewRequest extends FormRequest
{
    /**
     * Ownership of the booking or review is checked by the controller.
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
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'min:5', 'max:800'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating.*' => 'Please choose a star rating.',
            'comment.required' => 'Please write a few words about your experience.',
            'comment.min' => 'Please write a few words about your experience.',
            'comment.max' => 'Please keep your review under 800 characters.',
        ];
    }
}
