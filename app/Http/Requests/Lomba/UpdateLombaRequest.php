<?php

namespace App\Http\Requests\Lomba;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLombaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['admin', 'pembina'], true);
    }

    public function rules(): array
    {
        return [
            'id_ekskul' => [
                'nullable',
                'integer',
                Rule::exists('ekstrakurikuler', 'id_ekskul'),
            ],
            'nama_lomba' => ['required', 'string', 'max:150'],
            'tanggal' => ['required', 'date'],
            'tingkat' => ['required', 'string', 'max:30'],
            'lokasi' => ['nullable', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string'],
        ];
    }
}
