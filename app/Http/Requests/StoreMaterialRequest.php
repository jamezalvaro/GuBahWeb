<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; 
    }

    public function rules(): array
    {
        $isPremium = $this->user()->role === 'premium';

        return [
            'materials' => ['required', 'array', 'min:3'],
            'materials.*.name' => ['required', 'string', 'max:150'],
            'materials.*.quantity' => [
                $isPremium ? 'required' : 'nullable',
                'numeric',
                'min:1'
            ],
            'materials.*.price' => [
                $isPremium ? 'required' : 'nullable',
                'numeric',
                'min:1'
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'materials.min' => 'Mohon masukkan minimal 3 bahan baku.',
            'materials.*.name.required' => 'Nama bahan baku wajib diisi.',
            'materials.*.quantity.min' => 'Kuantitas wajib berupa angka lebih dari 0.',
            'materials.*.price.min' => 'Harga wajib berupa angka lebih dari 0.',
        ];
    }
}