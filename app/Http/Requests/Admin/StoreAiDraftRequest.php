<?php

namespace App\Http\Requests\Admin;

use App\Enums\DraftKind;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAiDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The brief is what the admin wants written: a topic for an article, the
     * question for an answer, the page for a search snippet. The context is
     * whatever the form already holds, so a draft builds on it rather than
     * starting over.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::enum(DraftKind::class)],
            'brief' => 'required|string|min:3|max:1000',
            'context' => 'nullable|string|max:20000',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kind.required' => 'نوع المسودة مطلوب.',
            'kind.enum' => 'نوع المسودة غير معروف.',
            'brief.required' => 'اكتب ما تريد أن يكتبه المساعد.',
            'brief.min' => 'الوصف قصير جدًا — اكتب الموضوع بكلمات أوضح.',
            'brief.max' => 'الوصف طويل جدًا.',
            'context.max' => 'النص المرفق طويل جدًا.',
        ];
    }

    public function kind(): DraftKind
    {
        return DraftKind::from($this->validated('kind'));
    }
}
