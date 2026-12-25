<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    // BARU: daftar field foto, dipakai juga oleh controller agar tidak ikut masuk ke tabel products
    public const PHOTO_FIELDS = ['foto_utama', 'foto_belakang', 'foto_depan', 'foto_detail', 'foto_tambahan'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $current = $this->route('product');

        // BARU: aturan satu foto
        $photo = ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'];

        return [
            'name' => ['required', 'string', 'max:150'],
            'sku' => ['required', 'string', 'max:40', Rule::unique('products', 'sku')->ignore($current)],
            'category_id' => ['required', 'exists:categories,id'],
            'drop_id' => ['nullable', 'exists:drops,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'material' => ['nullable', 'string', 'max:150'],
            'gsm' => ['nullable', 'integer', 'min:50', 'max:1500'],
            'price' => ['required', 'integer', 'min:0'],
            'cost_price' => ['required', 'integer', 'min:0'],
            'discount_percent' => ['required', 'integer', 'min:0', 'max:90'],
            'status' => ['required_without:intent', 'nullable', 'in:draft,live,locked,archived'],
            'intent' => ['nullable', 'in:draft,publish'],
            'captions' => ['nullable', 'array'],
            'captions.*' => ['nullable', 'string', 'max:60'],
            'edition_no' => ['nullable', 'integer', 'min:1', 'max:999'],
            'max_per_account' => ['nullable', 'integer', 'min:1', 'max:10'],
            'release_at' => ['nullable', 'date'],
            'color' => [Rule::requiredIf(! $current), 'nullable', 'string', 'max:40'],
            'stock' => ['nullable', 'array'],
            'stock.*' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'images' => ['nullable', 'array', 'max:8'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],

            // BARU: 4 slot foto utama + foto tambahan
            'foto_utama' => $photo,
            'foto_belakang' => $photo,
            'foto_depan' => $photo,
            'foto_detail' => $photo,
            'foto_tambahan' => ['nullable', 'array', 'max:6'],
            'foto_tambahan.*' => $photo,
        ];
    }

    // BARU: pesan error 
    public function messages(): array
    {
        $messages = [];

        foreach (['foto_utama', 'foto_belakang', 'foto_depan', 'foto_detail', 'foto_tambahan.*'] as $key) {
            $messages["$key.image"] = 'File harus berupa gambar JPG atau PNG.';
            $messages["$key.mimes"] = 'Format foto harus JPG atau PNG.';
            $messages["$key.max"] = 'Ukuran foto maksimal 5 MB.';
            $messages["$key.uploaded"] = 'Foto gagal diunggah. Pastikan ukurannya maksimal 5 MB.';
        }

        $messages['foto_tambahan.max'] = 'Foto tambahan maksimal 6 foto.';

        return $messages;
    }
}