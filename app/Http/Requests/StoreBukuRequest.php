<?php

namespace App\Http\Requests;

use App\Models\Buku;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBukuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->session()->has('admin_id');
    }

    protected function prepareForValidation(): void
    {
        $isbn = preg_replace('/[\s-]+/', '', (string) $this->input('isbn', ''));

        $this->merge([
            'judul' => trim((string) $this->input('judul', '')),
            'penulis' => trim((string) $this->input('penulis', '')),
            'penerbit' => trim((string) $this->input('penerbit', '')),
            'isbn' => $isbn,
            'sinopsis' => $this->filled('sinopsis') ? trim((string) $this->input('sinopsis')) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'sampul' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'judul' => ['required', 'string', 'max:200'],
            'penulis' => ['required', 'string', 'max:120'],
            'penerbit' => ['required', 'string', 'max:120'],
            'isbn' => ['required', 'regex:/^\d{13}$/', Rule::unique('buku', 'isbn')],
            'kategori' => ['required', 'string', Rule::in(Buku::KATEGORI_LIST)],
            'format' => ['required', 'string', Rule::in(Buku::FORMAT_LIST)],
            'halaman' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'tahun_terbit' => ['nullable', 'integer', 'min:1000', 'max:'.(now()->year + 1)],
            'sinopsis' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sampul.image' => 'Sampul harus berupa file gambar.',
            'sampul.mimes' => 'Format sampul harus JPG, PNG, atau WEBP.',
            'sampul.max' => 'Ukuran sampul maksimal 2 MB.',
            'judul.required' => 'Judul buku wajib diisi.',
            'judul.max' => 'Judul buku maksimal 200 karakter.',
            'penulis.required' => 'Nama penulis wajib diisi.',
            'penulis.max' => 'Nama penulis maksimal 120 karakter.',
            'penerbit.required' => 'Penerbit wajib diisi.',
            'penerbit.max' => 'Penerbit maksimal 120 karakter.',
            'isbn.required' => 'ISBN wajib diisi.',
            'isbn.regex' => 'ISBN-13 harus terdiri dari 13 angka.',
            'isbn.unique' => 'ISBN ini sudah terdaftar di katalog.',
            'kategori.required' => 'Pilih kategori buku.',
            'kategori.in' => 'Kategori buku tidak valid.',
            'format.required' => 'Pilih format buku.',
            'format.in' => 'Format buku tidak valid.',
            'halaman.integer' => 'Jumlah halaman harus berupa angka.',
            'halaman.min' => 'Jumlah halaman minimal 1.',
            'halaman.max' => 'Jumlah halaman maksimal 10000.',
            'tahun_terbit.integer' => 'Tahun terbit harus berupa angka.',
            'tahun_terbit.min' => 'Tahun terbit tidak valid.',
            'tahun_terbit.max' => 'Tahun terbit tidak valid.',
            'sinopsis.max' => 'Sinopsis maksimal 1000 karakter.',
        ];
    }
}
