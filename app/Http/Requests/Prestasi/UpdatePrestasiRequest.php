<?php

namespace App\Http\Requests\Prestasi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePrestasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['admin', 'pembina'], true);
    }

    public function rules(): array
    {
        return [
            'id_siswa' => [
                'required',
                'integer',
                Rule::exists('siswa', 'id_siswa'),
            ],
            'id_lomba' => [
                'required',
                'integer',
                Rule::exists('lomba', 'id_lomba'),
            ],
            'juara' => ['required', 'string', 'max:50'],
            'sertifikat' => [
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],
            'keterangan' => ['nullable', 'string'],
        ];
    }
}
