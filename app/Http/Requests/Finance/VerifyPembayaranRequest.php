<?php

namespace App\Http\Requests\Finance;

use App\Models\Pembayaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyPembayaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Pembayaran|null $pembayaran */
        $pembayaran = $this->route('pembayaran');

        return $pembayaran !== null
            && ($this->user()?->can('verify', $pembayaran) ?? false);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('keputusan'))) {
            $this->merge([
                'keputusan' => mb_strtolower(trim($this->input('keputusan'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'keputusan' => ['required', 'string', Rule::in(['terverifikasi', 'ditolak'])],
        ];
    }
}
