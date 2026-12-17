<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GenerateIdeationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'ingredients' => [
                'required',
                'string',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $items = array_filter(
                        array_map('trim', explode(',', (string) $value)),
                        fn (string $item) => $item !== ''
                    );

                    if (count($items) < 3) {
                        $fail('Mohon masukkan minimal 3 bahan baku yang dipisahkan dengan tanda koma (,).');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'ingredients.required' => 'Mohon masukkan daftar bahan baku terlebih dahulu.',
            'ingredients.max' => 'Daftar bahan baku terlalu panjang (maksimal 500 karakter).',
        ];
    }
}