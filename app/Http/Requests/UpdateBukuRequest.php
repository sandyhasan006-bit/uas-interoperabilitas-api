<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBukuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'judul' => ['sometimes', 'required', 'string', 'max:255'],
            'penulis' => ['sometimes', 'required', 'string', 'max:255'],
            'stok' => ['sometimes', 'required', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'judul.required' => 'Judul buku tidak boleh kosong.',
            'judul.string' => 'Judul buku harus berupa teks.',
            'judul.max' => 'Judul buku maksimal 255 karakter.',
            'penulis.required' => 'Nama penulis tidak boleh kosong.',
            'penulis.string' => 'Nama penulis harus berupa teks.',
            'penulis.max' => 'Nama penulis maksimal 255 karakter.',
            'stok.required' => 'Stok buku tidak boleh kosong.',
            'stok.integer' => 'Stok buku harus berupa bilangan bulat.',
            'stok.min' => 'Stok buku tidak boleh kurang dari 0.',
        ];
    }
}
