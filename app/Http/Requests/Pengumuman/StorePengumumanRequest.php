<?php

namespace App\Http\Requests\Pengumuman;

use App\Models\Pengumuman;
use Illuminate\Foundation\Http\FormRequest;

class StorePengumumanRequest extends FormRequest
{
    use PengumumanRequestRules;

    public function authorize(): bool
    {
        return $this->user()?->can('create', Pengumuman::class) ?? false;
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
