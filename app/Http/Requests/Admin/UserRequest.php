<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * An admin adding or editing a user. The role can only be chosen when adding.
 */
class UserRequest extends FormRequest
{
    /**
     * The route's role:admin middleware limits who gets here.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'role' => [Rule::excludeIf($user !== null), 'required', Rule::in([User::ROLE_CUSTOMER, User::ROLE_PROVIDER, User::ROLE_ADMIN])],
            'business_name' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:6'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.*' => 'Name is required.',
            'email.unique' => 'Email is already in use.',
            'email.*' => 'Enter a valid email.',
            'role.*' => 'Please choose a role.',
            'password.*' => 'Password must be at least 6 characters.',
        ];
    }
}
