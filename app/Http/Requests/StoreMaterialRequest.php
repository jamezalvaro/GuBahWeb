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
                $isPremium = in_array($this->user()?->role, ['premium', 'admin'], true),
                'numeric',
                'gt:0'
            ],
            'materials.*.price' => [
                $isPremium = in_array($this->user()?->role, ['premium', 'admin'], true),
                'numeric',
                'gt:0'
            ],
        ];
    }

    public function messages(): array
    {

    $isPremium = in_array($this->user()?->role, ['premium', 'admin'], true);
    
        return [
            'materials' => ['required', 'array', 'min:3'],
            'materials.*.name' => ['required', 'string', 'max:150'],
            'materials.*.quantity' => [$isPremium ? 'required' : 'nullable', 'numeric', 'gt:0'],
            'materials.*.price' => [$isPremium ? 'required' : 'nullable', 'numeric', 'gt:0'],
        ];
    }
}