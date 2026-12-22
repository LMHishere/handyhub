<?php

namespace App\Http\Requests\Account;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Change password on the Account page: the current password must be right.
 */
class UpdatePasswordRequest extends FormRequest
{
    /**
     * @var string
     */
    protected $errorBag = 'password';

    /**
     * Any logged-in user may change their own password; the route requires login.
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
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:6'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => 'Current password is incorrect.',
            'current_password.current_password' => 'Current password is incorrect.',
            'password.required' => 'New password must be at least 6 characters.',
            'password.min' => 'New password must be at least 6 characters.',
        ];
    }
}
