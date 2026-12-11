<?php

namespace App\Http\Requests\Pengumuman;

use App\Models\Ekstrakurikuler;
use App\Models\User;
use Closure;

trait PengumumanRequestRules
{
    protected function normalizePengumumanInput(): void
    {
        $input = [];

        foreach (['judul', 'isi'] as $field) {
            if (is_string($this->input($field))) {
                $input[$field] = trim($this->input($field));
            }
        }

        $idEkskul = $this->input('id_ekskul');
        if (is_string($idEkskul)) {
            $trimmed = trim($idEkskul);
            $input['id_ekskul'] = $trimmed === '' ? null : $trimmed;
        }

        if ($input !== []) {
            $this->merge($input);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function pengumumanRulesForUser(?User $user): array
    {
        $isPembina = $user?->role === 'pembina';

        $idEkskulRules = $isPembina
            ? [
                'required',
                'bail',
                'integer',
                'exists:ekstrakurikuler,id_ekskul',
                function (string $attribute, mixed $value, Closure $fail) use ($user): void {
                    $pembina = $user?->pembina;
                    if ($pembina === null) {
                        $fail('Profil pembina tidak ditemukan.');

                        return;
                    }

                    $owned = Ekstrakurikuler::query()
                        ->where('id_ekskul', (int) $value)
                        ->where('id_pembina', $pembina->id_pembina)
                        ->exists();

                    if (! $owned) {
                        $fail('Pembina hanya dapat memilih ekstrakurikuler binaannya.');
                    }
                },
            ]
            : ['nullable', 'bail', 'integer', 'exists:ekstrakurikuler,id_ekskul'];

        return [
            'id_ekskul' => $idEkskulRules,
            'judul' => ['required', 'string', 'max:150'],
            'isi' => ['required', 'string'],
        ];
    }
}
