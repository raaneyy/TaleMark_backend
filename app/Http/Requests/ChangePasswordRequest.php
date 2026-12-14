<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Validator;

class ChangePasswordRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => 'Kata sandi lama wajib diisi.',
            'current_password.string' => 'Kata sandi lama harus berupa teks.',
            'new_password.required' => 'Kata sandi baru wajib diisi.',
            'new_password.string' => 'Kata sandi baru harus berupa teks.',
            'new_password.min' => 'Kata sandi baru minimal 8 karakter.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ];
    }

    /**
     * Add checks that depend on the authenticated user's current password.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $user = $this->user();

                if ($user === null) {
                    return;
                }

                if (
                    ! $validator->errors()->has('current_password')
                    && ! Hash::check((string) $this->input('current_password'), $user->password)
                ) {
                    $validator->errors()->add('current_password', 'Kata sandi lama tidak sesuai.');
                }

                if (
                    ! $validator->errors()->has('new_password')
                    && Hash::check((string) $this->input('new_password'), $user->password)
                ) {
                    $validator->errors()->add('new_password', 'Kata sandi baru tidak boleh sama dengan kata sandi lama.');
                }
            },
        ];
    }
}
