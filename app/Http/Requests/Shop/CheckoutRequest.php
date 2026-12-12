<?php

namespace App\Http\Requests\Shop;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'address_id' => ['nullable', 'integer', 'exists:addresses,id'],
            'recipient_name' => ['required_without:address_id', 'nullable', 'string', 'max:120'],
            'recipient_phone' => ['required_without:address_id', 'nullable', 'string', 'max:20'],
            'shipping_address' => ['required_without:address_id', 'nullable', 'string', 'max:1000'],
            'shipping_city' => ['nullable', 'string', 'max:80'],
            'courier_note' => ['nullable', 'string', 'max:120'],
            'shipping_service_id' => ['required', 'integer', 'exists:shipping_services,id'],
            'insurance' => ['nullable', 'boolean'],
            'payment_method' => ['required', 'in:qris,va,cod'],
            'payment_channel' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'recipient_name.required_without' => 'Nama penerima wajib diisi atau pilih alamat tersimpan.',
            'recipient_phone.required_without' => 'Nomor telepon penerima wajib diisi atau pilih alamat tersimpan.',
            'shipping_address.required_without' => 'Alamat pengiriman wajib diisi atau pilih alamat tersimpan.',
            'shipping_service_id.required' => 'Pilih layanan pengiriman terlebih dahulu.',
            'payment_method.required' => 'Pilih metode pembayaran terlebih dahulu.',
            'payment_method.in' => 'Metode pembayaran harus QRIS, Virtual Account, atau COD.',
        ];
    }
}
