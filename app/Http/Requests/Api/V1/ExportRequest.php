<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\ExportFormat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExportRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'format' => ['sometimes', Rule::enum(ExportFormat::class)],
            'date' => ['sometimes', 'date_format:Y-m-d'],
            'from' => ['sometimes', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'date_format:Y-m-d', Rule::when($this->filled('from'), ['after_or_equal:from'])],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->route('date') !== null) {
            $this->merge(['date' => $this->route('date')]);
        }
    }
}
