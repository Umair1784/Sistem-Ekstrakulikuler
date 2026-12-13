<?php

namespace App\Http\Requests\Pendaftaran;

use Illuminate\Foundation\Http\FormRequest;

class StorePendaftaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'siswa';
    }

    public function rules(): array
    {
        return [
            'id_ekskul' => [
                'required',
                'integer',
                'exists:ekstrakurikuler,id_ekskul',
            ],
        ];
    }
}
