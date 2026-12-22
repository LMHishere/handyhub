<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Business fields are only kept for providers; customers' copies are dropped.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'role' => ['required', Rule::in([User::ROLE_CUSTOMER, User::ROLE_PROVIDER])],
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'business_name' => ['exclude_unless:role,'.User::ROLE_PROVIDER, 'required', 'string', 'max:255'],
            'location' => ['exclude_unless:role,'.User::ROLE_PROVIDER, 'nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'role.*' => 'Please choose an account type.',
            'name.*' => 'Please enter your full name.',
            'email.unique' => 'An account with this email already exists.',
            'email.*' => 'Please enter a valid email address.',
            'password.min' => 'Password must be at least 6 characters.',
            'password.confirmed' => 'The two passwords do not match.',
            'business_name.*' => 'Please enter your business name.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => Str::lower(trim((string) $this->input('email'))),
            'name' => trim((string) $this->input('name')),
        ]);
    }
}
