<?php

namespace App\Http\Requests\Admin;

use App\Services\AiAssistants;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAiSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * An empty provider, model or switch means "as the server's .env says".
     * Keys are not accepted here: they stay in .env.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'provider' => ['nullable', 'string', Rule::in(array_keys(AiAssistants::PROVIDERS))],
            'model' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9][A-Za-z0-9._\-:\/]*$/'],
            'visitor_chat_enabled' => 'nullable|boolean',
            'drafts_enabled' => 'nullable|boolean',
            'triage_enabled' => 'nullable|boolean',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'provider.in' => 'اختر مزوّدًا من القائمة.',
            'model.max' => 'اسم الموديل طويل أكثر من اللازم.',
            'model.regex' => 'اكتب اسم الموديل كما يظهر عند المزوّد، مثل gemini-3.5-flash-lite، بلا مسافات.',
            '*.boolean' => 'قيمة غير صالحة للتفعيل.',
        ];
    }
}
