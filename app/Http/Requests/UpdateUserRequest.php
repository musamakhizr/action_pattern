<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    /**
     * People may only change their own account.
     */
    public function authorize(): bool
    {
        return $this->user()->is($this->route('user'));
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($this->route('user'))],
            'profile_data' => 'sometimes|array:bio,location',
            'profile_data.bio' => 'required_with:profile_data|string|max:255',
            'profile_data.location' => 'required_with:profile_data|string|max:255',
        ];
    }
}
