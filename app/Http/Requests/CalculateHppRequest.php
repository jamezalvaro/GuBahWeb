<?php

namespace App\Http\Requests;

use App\Services\HppCalculatorService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CalculateHppRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['premium', 'admin'], true);
    }

    public function rules(): array
    {
        $allowedUnits = array_keys(HppCalculatorService::CONVERSION_RATES);

        return [
            'nama_resep' => ['required', 'string', 'max:255'],
            'innovation_id' => ['nullable', 'integer'],
            'yield_porsi' => ['nullable', 'integer', 'min:1'],
            'target_porsi' => ['nullable', 'integer', 'min:1'],
            'margin_persen' => ['required', 'numeric', 'min:0', 'max:1000'],
            'bahan' => ['required', 'array', 'min:1'],
            'bahan.*.nama' => ['required', 'string', 'max:150'],
            'bahan.*.label_asli' => ['nullable', 'string', 'max:255'],
            'bahan.*.req_qty' => ['required', 'numeric', 'gt:0'],
            'bahan.*.req_unit' => ['required', Rule::in($allowedUnits)],
            'bahan.*.buy_qty' => ['required', 'numeric', 'gt:0'],
            'bahan.*.buy_unit' => ['required', Rule::in($allowedUnits)],
            'bahan.*.buy_price' => ['required', 'numeric', 'gt:0'],
        ];
    }

    public function messages(): array
    {
        $numericGtZero = 'Harga dan Kuantitas wajib berupa angka lebih dari 0.';

        return [
            'bahan.min' => 'Minimal harus ada 1 bahan baku untuk dikalkulasi.',
            'bahan.*.nama.required' => 'Nama bahan baku wajib diisi.',
            'bahan.*.req_qty.required' => $numericGtZero,
            'bahan.*.req_qty.numeric' => $numericGtZero,
            'bahan.*.req_qty.gt' => $numericGtZero,
            'bahan.*.buy_qty.required' => $numericGtZero,
            'bahan.*.buy_qty.numeric' => $numericGtZero,
            'bahan.*.buy_qty.gt' => $numericGtZero,
            'bahan.*.buy_price.required' => $numericGtZero,
            'bahan.*.buy_price.numeric' => $numericGtZero,
            'bahan.*.buy_price.gt' => $numericGtZero,
            'yield_porsi.min' => 'Jumlah hasil porsi minimal 1.',
            'target_porsi.min' => 'Target produksi minimal 1 porsi.',
        ];
    }
}