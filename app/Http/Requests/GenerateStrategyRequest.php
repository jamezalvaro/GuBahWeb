<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GenerateStrategyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['premium', 'admin'], true);
    }

    public function rules(): array
    {
    return [
        'nama_resep' => ['required', 'string', 'max:255'],
        'bahan_baku' => ['required', 'string'],
        'harga_jual' => ['nullable', 'numeric', 'min:0'],
    ];
    }
}