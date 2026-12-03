<?php

namespace App\Livewire;

use App\Ai\Agents\SiteAssistant;
use App\Jobs\TriageVisitorRequest;
use App\Models\Visitor;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Laravel\Ai\Responses\Data\FinishReason;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

/**
 * The assistant a visitor can chat with from any page of the public site.
 *
 * A message goes out in two steps — send() puts the visitor's words on the
 * screen at once, reply() then waits on the assistant — so the visitor sees
 * their question land instead of staring at a frozen box.
 *
 * The conversation lives only in this component. It is written down only
 * when the visitor asks to be called back, and then as part of the request
 * the team reads.
 */
class SiteChat extends Component
{
    /**
     * Longer than this and the question belongs on a call, not in a chat box.
     */
    public const MESSAGE_LIMIT = 500;

    /**
     * Questions one conversation may ask before it is handed to a person.
     */
    public const TURN_LIMIT = 15;

    /**
     * @var list<array{role: 'user'|'assistant', content: string}>
     */
    #[Locked]
    public array $turns = [];

    #[Locked]
    public string $notice = '';

    #[Locked]
    public bool $callbackSent = false;

    public string $draft = '';

    public string $name = '';

    public string $phone = '';

    public static function available(): bool
    {
        return config('ai.assistants.visitor_chat.enabled') && filled(config('ai.providers.anthropic.key'));
    }

    public function send(): void
    {
        $this->notice = '';

        $this->validate(['draft' => 'required|string|max:'.self::MESSAGE_LIMIT], [
            'draft.required' => 'اكتب سؤالك أولًا.',
            'draft.max' => 'السؤال طويل — اختصره في '.self::MESSAGE_LIMIT.' حرف.',
        ]);

        if (! self::available() || $this->awaitingReply()) {
            return;
        }

        if ($this->questionsAsked() >= self::TURN_LIMIT) {
            $this->notice = 'وصلت المحادثة إلى حدّها. تواصل مع فريقنا مباشرة عبر واتساب أو اطلب اتصالًا وسنكمل معك.';

            return;
        }

        if (RateLimiter::tooManyAttempts($this->rateLimitKey(), $this->hourlyAllowance())) {
            $this->notice = 'أرسلت أسئلة كثيرة خلال وقت قصير. حاول بعد قليل، أو تواصل معنا عبر واتساب.';

            return;
        }

        RateLimiter::hit($this->rateLimitKey(), 3600);

        $this->turns[] = ['role' => 'user', 'content' => trim($this->draft)];
        $this->draft = '';
        $this->dispatch('site-chat-updated');
    }

    public function reply(): void
    {
        if (! $this->awaitingReply()) {
            return;
        }

        $history = array_slice($this->turns, 0, -1);
        $question = $this->turns[array_key_last($this->turns)]['content'];

        try {
            $response = SiteAssistant::make(history: $history)->prompt($question);
            $answer = trim($response->text);

            if ($response->steps->last()?->finishReason === FinishReason::ContentFilter || $answer === '') {
                $answer = 'عذرًا، لا أستطيع المساعدة في هذا. يسعد فريقنا الإجابة عبر واتساب أو باتصال منّا.';
            }
        } catch (Throwable $exception) {
            Log::warning('Site chat reply failed', ['error' => $exception->getMessage()]);

            array_pop($this->turns);
            $this->notice = 'تعذّر الرد الآن. حاول مرة أخرى بعد قليل، أو تواصل معنا عبر واتساب.';
            $this->dispatch('site-chat-updated');

            return;
        }

        $this->turns[] = ['role' => 'assistant', 'content' => $answer];
        $this->dispatch('site-chat-updated');
    }

    /**
     * Turns the conversation into a request on the visitors screen, with the
     * chat attached so whoever calls back knows what was already asked.
     */
    public function requestCallback(): void
    {
        $this->validate([
            'name' => 'required|string|min:2|max:120',
            // Same tolerance as the contact form: a strict rule loses the lead.
            'phone' => ['required', 'string', 'regex:/^[\d\s+\-()]{9,20}$/'],
        ], [
            'name.required' => 'اكتب اسمك.',
            'name.min' => 'الاسم قصير جدًا.',
            'phone.required' => 'رقم الجوال مطلوب.',
            'phone.regex' => 'تحقق من رقم الجوال — يقبل الأرقام والمسافات وعلامة + فقط.',
        ]);

        if ($this->callbackSent) {
            return;
        }

        [$first, $last] = array_pad(explode(' ', Str::squish($this->name), 2), 2, null);

        $visitor = Visitor::create([
            'first_name' => $first,
            'last_name' => $last,
            'phone' => trim($this->phone),
            'form_name' => 'assistant_chat',
            'message' => $this->transcript(),
        ]);

        if ($visitor->needsTriage()) {
            TriageVisitorRequest::dispatchAfterResponse($visitor->id);
        }

        $this->callbackSent = true;
        $this->reset(['name', 'phone']);
    }

    public function whatsappUrl(): string
    {
        return 'https://wa.me/'.config('services.whatsapp_public.number').'?text='
            .urlencode('السلام عليكم، تواصلت مع المساعد في موقعكم وأرغب في التحدث مع أحد الفريق.');
    }

    /**
     * An answer as HTML: escaped first, then only its links and bold text
     * turned back into markup. Nothing else the model writes becomes a tag.
     */
    public function formatAnswer(string $text): string
    {
        $html = e($text);

        $html = preg_replace(
            '/\[([^\]\n]{1,200})\]\((https?:\/\/[^\s)]+)\)/u',
            '<a href="$2" class="font-bold text-[#498E49] underline" target="_blank" rel="noopener">$1</a>',
            $html,
        );

        $html = preg_replace(
            '/(?<!href=")(?<!">)(https?:\/\/[^\s<]+[^\s<.,،)])/u',
            '<a href="$1" class="font-bold text-[#498E49] underline break-all" target="_blank" rel="noopener">$1</a>',
            $html,
        );

        return preg_replace('/\*\*([^*\n]+)\*\*/u', '<strong>$1</strong>', $html);
    }

    private function awaitingReply(): bool
    {
        return $this->turns !== [] && $this->turns[array_key_last($this->turns)]['role'] === 'user';
    }

    private function questionsAsked(): int
    {
        return count(array_filter($this->turns, fn (array $turn): bool => $turn['role'] === 'user'));
    }

    /**
     * The chat as the team will read it, capped so a long conversation does
     * not bury the request it is attached to.
     */
    private function transcript(): ?string
    {
        if ($this->turns === []) {
            return null;
        }

        return Str::limit(collect($this->turns)
            ->map(fn (array $turn): string => ($turn['role'] === 'user' ? 'الزائر: ' : 'المساعد: ').$turn['content'])
            ->implode("\n\n"), 4000);
    }

    private function rateLimitKey(): string
    {
        return 'site-chat:'.request()->ip();
    }

    private function hourlyAllowance(): int
    {
        return max(1, (int) config('ai.assistants.visitor_chat.messages_per_hour'));
    }

    public function render()
    {
        return view('livewire.site-chat');
    }
}
