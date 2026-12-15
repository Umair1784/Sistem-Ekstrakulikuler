<?php

namespace App\Http\Requests\Ekstrakurikuler;

use App\Models\Ekstrakurikuler;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEkstrakurikulerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ekstrakurikuler = $this->route('ekskul');

        return $ekstrakurikuler instanceof Ekstrakurikuler
            && ($this->user()?->can('update', $ekstrakurikuler) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $normalized = [
            'nama_ekskul' => trim((string) $this->input('nama_ekskul')),
        ];

        if (is_string($this->input('id_pembina'))) {
            $normalized['id_pembina'] = trim($this->input('id_pembina'));
        }

        foreach (['deskripsi', 'visi', 'misi'] as $field) {
            if (is_string($this->input($field))) {
                $trimmed = trim($this->input($field));
                $normalized[$field] = $trimmed === '' ? null : $trimmed;
            }
        }

        $this->merge($normalized);
    }

    public function rules(): array
    {
        return [
            'id_pembina' => [
                'required',
                'integer',
                'exists:pembina,id_pembina',
            ],
            'nama_ekskul' => [
                'required',
                'string',
                'max:100',
            ],
            'deskripsi' => [
                'nullable',
                'string',
            ],
            'visi' => [
                'nullable',
                'string',
            ],
            'misi' => [
                'nullable',
                'string',
            ],
        ];
    }
}
