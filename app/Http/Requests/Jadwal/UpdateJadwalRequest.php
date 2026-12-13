<?php

namespace App\Http\Requests\Jadwal;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateJadwalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array(
            $this->user()?->role,
            ['admin', 'pembina'],
            true
        );
    }

    public function rules(): array
    {
        return [
            'id_ekskul' => [
                'required',
                'integer',
                'exists:ekstrakurikuler,id_ekskul',
            ],
            'hari' => [
                'required',
                'string',
                Rule::in(config('ekskulku.hari', [])),
            ],
            'jam_mulai' => [
                'required',
                'date_format:H:i',
            ],
            'jam_selesai' => [
                'required',
                'date_format:H:i',
                'after:jam_mulai',
            ],
            'lokasi' => [
                'required',
                'string',
                'max:255',
            ],
        ];
    }
}
