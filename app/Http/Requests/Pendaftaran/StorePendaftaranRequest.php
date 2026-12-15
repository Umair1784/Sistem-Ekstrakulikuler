<?php

namespace App\Http\Requests\Pendaftaran;

use App\Models\Pendaftaran;
use Illuminate\Foundation\Http\FormRequest;

class StorePendaftaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Pendaftaran::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('id_ekskul'))) {
            $this->merge([
                'id_ekskul' => trim($this->input('id_ekskul')),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'id_ekskul' => [
                'bail',
                'required',
                'integer',
                'exists:ekstrakurikuler,id_ekskul',
            ],
        ];
    }
}
