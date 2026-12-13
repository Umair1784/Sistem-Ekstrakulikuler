<?php

namespace App\Http\Requests\Finance;

use App\Models\Pembayaran;
use App\Support\Money\DecimalCents;
use Carbon\Carbon;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePembayaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Pembayaran::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $input = [];

        if (is_string($this->input('jumlah_bayar'))) {
            $input['jumlah_bayar'] = trim($this->input('jumlah_bayar'));
        }

        if (is_string($this->input('metode_pembayaran'))) {
            $input['metode_pembayaran'] = mb_strtolower(trim($this->input('metode_pembayaran')));
        }

        foreach (['tanggal_bayar', 'keterangan'] as $nullableField) {
            if (is_string($this->input($nullableField))) {
                $trimmed = trim($this->input($nullableField));
                $input[$nullableField] = $trimmed === '' ? null : $trimmed;
            }
        }

        if ($input !== []) {
            $this->merge($input);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'jumlah_bayar' => [
                'required',
                'string',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! DecimalCents::isValidPositive($value)) {
                        $fail('Jumlah bayar harus berupa angka desimal positif maksimal 2 angka di belakang koma.');
                    }
                },
            ],
            'metode_pembayaran' => [
                'required',
                'string',
                Rule::in((array) config('ekskulku.metode_pembayaran', ['tunai', 'transfer'])),
            ],
            'tanggal_bayar' => [
                'nullable',
                'string',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value !== null && self::parseDateTime((string) $value) === null) {
                        $fail('Format tanggal bayar tidak valid (gunakan YYYY-MM-DD HH:MM:SS, datetime-local, atau YYYY-MM-DD).');
                    }
                },
            ],
            'keterangan' => ['nullable', 'string'],
        ];
    }

    public static function parseDateTime(?string $raw): ?string
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        $formats = [
            ['input' => 'Y-m-d H:i:s', 'check' => 'Y-m-d H:i:s'],
            ['input' => '!Y-m-d\TH:i', 'check' => 'Y-m-d\TH:i'],
            ['input' => '!Y-m-d', 'check' => 'Y-m-d'],
        ];

        foreach ($formats as $format) {
            try {
                $parsed = Carbon::createFromFormat($format['input'], $raw, 'Asia/Jakarta');
            } catch (\Throwable) {
                continue;
            }

            if ($parsed !== false && $parsed->format($format['check']) === $raw) {
                return $parsed->format('Y-m-d H:i:s');
            }
        }

        return null;
    }
}
