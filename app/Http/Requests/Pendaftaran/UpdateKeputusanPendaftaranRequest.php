<?php

namespace App\Http\Requests\Pendaftaran;

use App\Models\Pendaftaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKeputusanPendaftaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        $pendaftaran = $this->route('pendaftaran');

        return $pendaftaran instanceof Pendaftaran
            && ($this->user()?->can('decide', $pendaftaran) ?? false);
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
            'keputusan' => [
                'required',
                'string',
                Rule::in(['disetujui', 'ditolak']),
            ],
        ];
    }
}
