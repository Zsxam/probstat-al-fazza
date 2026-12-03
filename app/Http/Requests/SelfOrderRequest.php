<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SelfOrderRequest extends FormRequest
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
            'customer_name' => 'required|string|max:100',
            'customer_phone' => 'nullable|string|max:15',
            'dining_option' => 'required|in:dine-in,take-away',
            'table_number' => 'nullable|string|max:20',
            'payment_choice' => 'required|in:cash_kasir,midtrans',
            'notes' => 'nullable|string|max:200',
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Silakan pilih minimal 1 menu terlebih dahulu.',
            'items.min' => 'Silakan pilih minimal 1 menu terlebih dahulu.',
            'customer_name.required' => 'Mohon isi nama panggilan Anda.',
            'dining_option.required' => 'Pilih makan di tempat atau bawa pulang.',
            'payment_choice.required' => 'Pilih metode pembayaran.',
        ];
    }
}

