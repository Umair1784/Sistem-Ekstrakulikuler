<?php

namespace App\Http\Requests\Finance;

use App\Models\Tagihan;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTagihanRequest extends FormRequest
{
    use TagihanRequestRules;

    public function authorize(): bool
    {
        /** @var Tagihan|null $tagihan */
        $tagihan = $this->route('tagihan');

        return $tagihan !== null
            && ($this->user()?->can('update', $tagihan) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeTagihanInput();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->tagihanRules();
    }
}
