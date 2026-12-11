<?php

namespace App\Http\Requests\Pengumuman;

use App\Models\Pengumuman;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePengumumanRequest extends FormRequest
{
    use PengumumanRequestRules;

    public function authorize(): bool
    {
        /** @var Pengumuman|null $pengumuman */
        $pengumuman = $this->route('pengumuman');

        return $pengumuman !== null
            && ($this->user()?->can('update', $pengumuman) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->normalizePengumumanInput();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->pengumumanRulesForUser($this->user());
    }
}
