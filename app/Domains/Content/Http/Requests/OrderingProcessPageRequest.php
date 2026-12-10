<?php

namespace App\Domains\Content\Http\Requests;

use App\Domains\Content\Domain\OrderingProcessContent;
use Illuminate\Foundation\Http\FormRequest;

class OrderingProcessPageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'intro' => ['nullable', 'string', 'max:2000'],
            'steps' => ['nullable', 'array', 'max:'.OrderingProcessContent::MAX_STEPS],
            'steps.*.title' => ['nullable', 'string', 'max:255'],
            'steps.*.description' => ['nullable', 'string', 'max:2000'],
            'steps.*.branches' => ['nullable', 'array', 'max:'.OrderingProcessContent::MAX_BRANCHES],
            'steps.*.branches.*.title' => ['nullable', 'string', 'max:255'],
            'steps.*.branches.*.flow' => ['nullable', 'string', 'max:500'],
            'steps.*.branches.*.description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'steps.max' => 'Tối đa '.OrderingProcessContent::MAX_STEPS.' bước.',
            'steps.*.branches.max' => 'Mỗi bước có tối đa '.OrderingProcessContent::MAX_BRANCHES.' nhánh.',
            'steps.*.title.max' => 'Tiêu đề bước không được vượt quá 255 ký tự.',
            'steps.*.description.max' => 'Mô tả bước không được vượt quá 2000 ký tự.',
        ];
    }
}
