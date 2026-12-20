<?php

namespace App\Http\Requests;

use App\Models\UserBook;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateReadingStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('status') && is_string($this->input('status'))) {
            $normalized = UserBook::normalizeStatus($this->input('status'));

            if ($normalized !== null) {
                $this->merge(['status' => $normalized]);
            }
        }

        if (! $this->exists('current_page') && $this->exists('last_page')) {
            $this->merge(['current_page' => $this->input('last_page')]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
                Rule::in([
                    UserBook::STATUS_MAU_DIBACA,
                    UserBook::STATUS_SEDANG_DIBACA,
                    UserBook::STATUS_SUDAH_DIBACA,
                ]),
            ],
            'current_page' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Status bacaan wajib diisi.',
            'status.in' => 'Status bacaan harus berupa Mau Dibaca, Sedang Dibaca, atau Sudah Dibaca.',
            'current_page.integer' => 'Halaman saat ini harus berupa angka.',
            'current_page.min' => 'Halaman saat ini tidak boleh negatif.',
            'current_page.max' => 'Halaman saat ini maksimal 10000.',
        ];
    }
}
