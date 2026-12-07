<?php

namespace App\Mcp\Tools;

/**
 * The same limits the panel's FAQ form enforces, shared by the tools that
 * write FAQ entries.
 */
final class FaqRules
{
    /**
     * @var array<string, string>
     */
    public const RULES = [
        'question' => 'required|string|max:160',
        'answer' => 'required|string|min:40|max:1000',
    ];

    /**
     * @var array<string, string>
     */
    public const MESSAGES = [
        'question.max' => 'The question must be 160 characters or fewer.',
        'answer.min' => 'The answer must be at least 40 characters.',
        'answer.max' => 'The answer must be 1000 characters or fewer.',
    ];
}
