<?php

namespace App\Http\Requests\Absensi;

use Illuminate\Foundation\Http\FormRequest;

class CheckInAbsensiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'siswa';
    }

    public function rules(): array
    {
        return [
            'id_jadwal' => [
                'required',
                'integer',
                'exists:jadwal,id_jadwal',
            ],
        ];
    }
}
