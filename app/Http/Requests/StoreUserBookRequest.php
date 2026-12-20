<?php

namespace App\Http\Requests;

use App\Models\Buku;
use App\Models\UserBook;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreUserBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $judul = $this->input('judul', $this->input('book_name'));
        $penulis = $this->input('penulis', $this->input('author'));
        $penerbit = $this->input('penerbit', $this->input('publisher'));
        $kategori = $this->input('kategori', $this->input('genre'));
        $halaman = $this->input('halaman', $this->input('page'));
        $currentPage = $this->input('current_page', $this->input('last_page'));
        $sinopsis = $this->input('sinopsis', $this->input('synopsis'));
        $negara = $this->input('negara', $this->input('country'));
        $rawIsbn = $this->input('isbn');
        $isbn = is_string($rawIsbn) ? preg_replace('/[\s-]+/', '', $rawIsbn) : $rawIsbn;

        $rawStatus = $this->input('status', $this->input('status_baca'));
        if ($rawStatus === null || (is_string($rawStatus) && trim($rawStatus) === '')) {
            $status = UserBook::STATUS_MAU_DIBACA;
        } elseif (is_string($rawStatus)) {
            $status = UserBook::normalizeStatus($rawStatus) ?? trim($rawStatus);
        } else {
            $status = $rawStatus;
        }

        $this->merge([
            'judul' => is_string($judul) ? trim($judul) : $judul,
            'penulis' => is_string($penulis) ? trim($penulis) : $penulis,
            'penerbit' => is_string($penerbit) && trim($penerbit) !== '' ? trim($penerbit) : null,
            'kategori' => is_string($kategori) && trim($kategori) !== '' ? trim($kategori) : null,
            'halaman' => $halaman === '' ? null : $halaman,
            'current_page' => $currentPage === '' ? null : $currentPage,
            'tahun_terbit' => $this->input('tahun_terbit') === '' ? null : $this->input('tahun_terbit'),
            'sinopsis' => is_string($sinopsis) && trim($sinopsis) !== '' ? trim($sinopsis) : null,
            'negara' => is_string($negara) && trim($negara) !== '' ? trim($negara) : null,
            'isbn' => is_string($isbn) && $isbn !== '' ? $isbn : null,
            'status' => $status,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:255'],
            'penulis' => ['required', 'string', 'max:150'],
            'penerbit' => ['nullable', 'string', 'max:150'],
            'isbn' => ['nullable', 'regex:/^\d{13}$/', Rule::unique('buku', 'isbn')],
            'kategori' => ['nullable', 'string', 'max:100'],
            'format' => ['nullable', 'string', Rule::in(Buku::FORMAT_LIST)],
            'halaman' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'current_page' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'tahun_terbit' => ['nullable', 'integer', 'min:1000', 'max:'.(now()->year + 1)],
            'sinopsis' => ['nullable', 'string', 'max:2000'],
            'negara' => ['nullable', 'string', 'max:100'],
            'sampul' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'status' => [
                'required',
                'string',
                Rule::in([
                    UserBook::STATUS_MAU_DIBACA,
                    UserBook::STATUS_SEDANG_DIBACA,
                    UserBook::STATUS_SUDAH_DIBACA,
                ]),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'judul.required' => 'Judul buku wajib diisi.',
            'judul.max' => 'Judul buku maksimal 255 karakter.',
            'penulis.required' => 'Nama penulis wajib diisi.',
            'penulis.max' => 'Nama penulis maksimal 150 karakter.',
            'penerbit.max' => 'Penerbit maksimal 150 karakter.',
            'isbn.regex' => 'ISBN-13 harus terdiri dari 13 angka.',
            'isbn.unique' => 'ISBN ini sudah terdaftar di katalog atau antrean validasi.',
            'kategori.max' => 'Kategori maksimal 100 karakter.',
            'format.in' => 'Format buku harus Paperback, Hardcover, atau E-book.',
            'halaman.integer' => 'Jumlah halaman harus berupa angka.',
            'halaman.min' => 'Jumlah halaman minimal 1.',
            'halaman.max' => 'Jumlah halaman maksimal 10000.',
            'current_page.integer' => 'Halaman saat ini harus berupa angka.',
            'current_page.min' => 'Halaman saat ini tidak boleh negatif.',
            'current_page.max' => 'Halaman saat ini maksimal 10000.',
            'tahun_terbit.integer' => 'Tahun terbit harus berupa angka.',
            'tahun_terbit.min' => 'Tahun terbit tidak valid.',
            'tahun_terbit.max' => 'Tahun terbit tidak valid.',
            'sinopsis.max' => 'Sinopsis maksimal 2000 karakter.',
            'sampul.image' => 'Sampul harus berupa file gambar.',
            'sampul.mimes' => 'Format sampul harus JPG, PNG, atau WEBP.',
            'sampul.max' => 'Ukuran sampul maksimal 2 MB.',
            'status.required' => 'Status bacaan wajib diisi.',
            'status.string' => 'Status bacaan harus berupa teks.',
            'status.in' => 'Status bacaan harus berupa Akan Dibaca (TBR), Sedang Dibaca, atau Sudah Selesai.',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $validator->errors()->hasAny(['halaman', 'current_page'])) {
                    $totalPages = $this->input('halaman');
                    $currentPage = $this->input('current_page');

                    if ($totalPages !== null && $currentPage !== null && (int) $currentPage > (int) $totalPages) {
                        $validator->errors()->add(
                            'current_page',
                            'Halaman saat ini tidak boleh melebihi total halaman buku.'
                        );
                    }
                }

                if ($validator->errors()->hasAny(['judul', 'penulis'])) {
                    return;
                }

                $userId = $this->user()?->id;
                $judul = mb_strtolower((string) $this->input('judul'));
                $penulis = mb_strtolower((string) $this->input('penulis'));

                $duplicateExists = Buku::query()
                    ->whereRaw('LOWER(book_name) = ?', [$judul])
                    ->whereRaw('LOWER(author) = ?', [$penulis])
                    ->where(function ($query) use ($userId): void {
                        $query->where('status_validasi', Buku::STATUS_VALID)
                            ->orWhere(function ($sub) use ($userId): void {
                                $sub->where('status_validasi', Buku::STATUS_MENUNGGU)
                                    ->where('submitted_by_user_id', $userId);
                            });
                    })
                    ->exists();

                if ($duplicateExists) {
                    $validator->errors()->add(
                        'judul',
                        'Buku dengan judul dan penulis yang sama sudah ada di katalog atau sedang menunggu validasi.'
                    );
                }
            },
        ];
    }
}
