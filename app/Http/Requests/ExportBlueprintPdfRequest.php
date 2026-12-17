<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ExportBlueprintPdfRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['premium', 'admin'], true);
    }

    public function rules(): array
    {
        return [
            'nama_resep' => ['required', 'string', 'max:255'],
            'waktu_total' => ['nullable', 'string'],
            'alat_dibutuhkan' => ['nullable', 'array'],
            'langkah_langkah' => ['nullable', 'array'],
            'bahan' => ['required', 'array'],
            'yield_porsi' => ['nullable', 'integer', 'min:1'],
            'target_porsi' => ['nullable', 'integer', 'min:1'],
            'total_hpp' => ['required', 'numeric', 'min:0'],
            'hpp_per_porsi' => ['required', 'numeric', 'min:0'],
            'total_hpp_scale_up' => ['nullable', 'numeric', 'min:0'],
            'harga_jual' => ['required', 'numeric', 'min:0'],
            'margin_persen' => ['required', 'numeric', 'min:0'],
            'strategi' => ['nullable', 'array'],
        ];
    }
}