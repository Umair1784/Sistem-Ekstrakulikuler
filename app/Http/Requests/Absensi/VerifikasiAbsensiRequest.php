<?php

namespace App\Http\Requests\Absensi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifikasiAbsensiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'pembina';
    }

    public function rules(): array
    {
        return [
            'status_kehadiran' => [
                'required',
                'string',
                Rule::in(['hadir', 'izin', 'sakit', 'alfa']),
            ],
            'keterangan' => [
                'nullable',
                'string',
            ],
        ];
    }
}
