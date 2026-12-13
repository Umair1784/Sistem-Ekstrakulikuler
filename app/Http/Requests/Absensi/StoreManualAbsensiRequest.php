<?php

namespace App\Http\Requests\Absensi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreManualAbsensiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'pembina';
    }

    public function rules(): array
    {
        return [
            'id_pendaftaran' => [
                'required',
                'integer',
                'exists:pendaftaran,id_pendaftaran',
            ],
            'id_jadwal' => [
                'required',
                'integer',
                'exists:jadwal,id_jadwal',
            ],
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
