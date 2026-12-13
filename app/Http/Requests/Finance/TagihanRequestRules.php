<?php

namespace App\Http\Requests\Finance;

use App\Support\Money\DecimalCents;
use Closure;
use Illuminate\Validation\Rule;

trait TagihanRequestRules
{
    protected function normalizeTagihanInput(): void
    {
        $input = [];

        foreach (['id_pendaftaran', 'nominal', 'tanggal_tagihan', 'jatuh_tempo'] as $field) {
            if (is_string($this->input($field))) {
                $input[$field] = trim($this->input($field));
            }
        }

        if (is_string($this->input('jenis_tagihan'))) {
            $input['jenis_tagihan'] = mb_strtolower(trim($this->input('jenis_tagihan')));
        }

        if (is_string($this->input('periode'))) {
            $collapsed = preg_replace('/\s+/', ' ', trim($this->input('periode')));
            $input['periode'] = is_string($collapsed) ? $collapsed : trim($this->input('periode'));
        }

        if ($input !== []) {
            $this->merge($input);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function tagihanRules(): array
    {
        return [
            'id_pendaftaran' => ['bail', 'required', 'integer', 'exists:pendaftaran,id_pendaftaran'],
            'jenis_tagihan' => [
                'required',
                'string',
                Rule::in((array) config('ekskulku.jenis_tagihan', ['iuran', 'perlengkapan', 'kegiatan'])),
            ],
            'nominal' => [
                'required',
                'string',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! DecimalCents::isValidPositive($value)) {
                        $fail('Nominal harus berupa angka desimal positif maksimal 2 angka di belakang koma.');
                    }
                },
            ],
            'periode' => ['required', 'string', 'max:30'],
            'tanggal_tagihan' => ['required', 'date_format:Y-m-d'],
            'jatuh_tempo' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_tagihan'],
        ];
    }
}
