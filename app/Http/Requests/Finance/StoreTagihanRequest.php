<?php

namespace App\Http\Requests\Finance;

use App\Models\Tagihan;
use Illuminate\Foundation\Http\FormRequest;

class StoreTagihanRequest extends FormRequest
{
    use TagihanRequestRules;

    public function authorize(): bool
    {
        return $this->user()?->can('create', Tagihan::class) ?? false;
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
