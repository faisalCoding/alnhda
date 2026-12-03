<?php

namespace App\Models;

use App\Enums\RequestCategory;
use App\Enums\RequestPriority;
use Database\Factories\VisitorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A request left through one of the site's forms, or by a visitor who asked
 * the chat assistant to have someone call them back.
 */
class Visitor extends Model
{
    /** @use HasFactory<VisitorFactory> */
    use HasFactory;

    protected $fillable = [
        'first_name',
        'last_name',
        'phone',
        'email',
        'form_name',
        'message',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ai_category' => RequestCategory::class,
            'ai_priority' => RequestPriority::class,
            'triaged_at' => 'datetime',
        ];
    }

    /**
     * Whether there is anything worth reading: a bare name and number says
     * nothing the form it came from does not already say.
     */
    public function needsTriage(): bool
    {
        return filled($this->message) && $this->triaged_at === null;
    }

    /**
     * What the request says, without who sent it: the name, number and email
     * stay on the server and never reach the triage assistant.
     */
    public function triageText(): string
    {
        return collect([
            'النموذج: '.($this->form_name ?? 'غير معروف'),
            filled($this->message) ? "الرسالة:\n".$this->message : 'لم يكتب رسالة.',
        ])->filter()->implode("\n");
    }
}
