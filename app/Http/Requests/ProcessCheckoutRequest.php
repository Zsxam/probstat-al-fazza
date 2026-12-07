<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProcessCheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|integer|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'required|email|max:255',
            'customer_phone' => ['required', 'string', 'regex:/^[0-9]{10,13}$/'],
            'delivery_date' => 'required|date',
            'shipping_method' => 'nullable|in:kurir_toko,ekspedisi,ambil_toko',
            'expedition_service' => 'nullable|string|max:60',
            'shipping_distance_km' => 'nullable|numeric|min:0|max:5000',
            'delivery_address' => 'required_unless:shipping_method,ambil_toko|nullable|string|max:300',
            'destination_lat' => 'nullable|numeric|between:-90,90',
            'destination_lng' => 'nullable|numeric|between:-180,180',
            'notes' => 'nullable|string|max:200',
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Keranjang belanja tidak boleh kosong.',
            'items.array' => 'Format keranjang tidak valid.',
            'items.min' => 'Keranjang belanja minimal berisi 1 produk.',
            'items.*.id.required' => 'Format keranjang lama terdeteksi (ID produk kosong). Mohon kosongkan keranjang lalu tambahkan ulang produk.',
            'items.*.id.exists' => 'Salah satu produk di keranjang tidak ditemukan di database.',
            'customer_name.required' => 'Nama lengkap wajib diisi.',
            'customer_email.required' => 'Email wajib diisi.',
            'customer_email.email' => 'Format email tidak valid.',
            'customer_phone.required' => 'Nomor WhatsApp wajib diisi.',
            'customer_phone.regex' => 'Nomor HP hanya boleh berisi angka (10-13 digit).',
            'delivery_date.required' => 'Tanggal pengiriman wajib diisi.',
            'delivery_address.required' => 'Alamat pengiriman wajib diisi.',
            'delivery_address.max' => 'Detail alamat maksimal 300 karakter.',
            'notes.max' => 'Catatan maksimal 200 karakter.',
        ];
    }
}
