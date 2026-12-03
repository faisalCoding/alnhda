{{-- The visitor assistant. Opening and closing, scrolling and the two-step
     send live in Alpine (siteChat in resources/js/site/components.js); the
     conversation itself lives on the server. --}}
<div x-data="siteChat" x-on:site-chat-updated.window="scrollDown()" x-on:keydown.escape.window="close()" dir="rtl">

    {{-- Launcher, opposite corner to the WhatsApp bubble --}}
    <button type="button" x-show="!open" x-on:click="toggle()"
        class="fixed bottom-6 left-6 z-50 flex items-center gap-2 rounded-full bg-[#498E49] px-4 py-3.5 text-white shadow-2xl transition-colors hover:bg-[#3c763c]"
        aria-label="افتح المساعد الذكي">
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round"
                d="M8.625 9.75a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0ZM2.25 12.76c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 0 1 .778-.332 48.294 48.294 0 0 0 5.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" />
        </svg>
        <span class="hidden text-sm font-bold sm:inline">اسأل المساعد</span>
    </button>

    {{-- Panel --}}
    <section x-show="open" x-cloak x-transition.opacity role="dialog" aria-label="المساعد الذكي لكيان النهضة"
        class="fixed inset-x-4 bottom-4 z-[70] flex max-h-[min(36rem,calc(100vh-2rem))] flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl sm:inset-x-auto sm:left-6 sm:w-96">

        <header class="flex items-center justify-between gap-3 bg-[#498E49] px-4 py-3 text-white">
            <div>
                <p class="font-bold">مساعد كيان النهضة</p>
                <p class="text-xs text-white/80">يجيب من محتوى الموقع — للتفاصيل الدقيقة تواصل مع الفريق</p>
            </div>
            <button type="button" x-on:click="close()" class="rounded-lg p-1.5 hover:bg-white/15" aria-label="إغلاق">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </header>

        <div x-ref="log" class="flex flex-1 flex-col gap-3 overflow-y-auto bg-gray-50 px-4 py-4 text-sm leading-relaxed" aria-live="polite">
            <div class="max-w-[85%] self-start rounded-2xl rounded-tr-sm bg-white px-3.5 py-2.5 text-gray-800 shadow-sm">
                أهلًا بك! أنا المساعد الرقمي لكيان النهضة العقارية. اسألني عن مشاريعنا ووحداتنا وضماناتنا وطريقة التواصل.
            </div>

            @foreach ($turns as $index => $turn)
                @if ($turn['role'] === 'user')
                    <div wire:key="turn-{{ $index }}"
                        class="max-w-[85%] self-end whitespace-pre-line rounded-2xl rounded-tl-sm bg-[#498E49] px-3.5 py-2.5 text-white">{{ $turn['content'] }}</div>
                @else
                    <div wire:key="turn-{{ $index }}"
                        class="max-w-[85%] self-start whitespace-pre-line rounded-2xl rounded-tr-sm bg-white px-3.5 py-2.5 text-gray-800 shadow-sm">{!! $this->formatAnswer($turn['content']) !!}</div>
                @endif
            @endforeach

            <div wire:loading.flex wire:target="reply" class="items-center gap-1 self-start rounded-2xl bg-white px-4 py-3 shadow-sm" aria-label="المساعد يكتب">
                <span class="h-2 w-2 animate-bounce rounded-full bg-gray-400"></span>
                <span class="h-2 w-2 animate-bounce rounded-full bg-gray-400 [animation-delay:150ms]"></span>
                <span class="h-2 w-2 animate-bounce rounded-full bg-gray-400 [animation-delay:300ms]"></span>
            </div>

            @if ($notice !== '')
                <p class="rounded-xl bg-amber-50 px-3 py-2 text-xs font-medium text-amber-700">{{ $notice }}</p>
            @endif

            {{-- Hand-over to a person --}}
            <div x-show="callback" x-cloak class="rounded-2xl border border-gray-200 bg-white p-3">
                @if ($callbackSent)
                    <p class="text-sm font-bold text-[#498E49]">وصل طلبك، وسيتصل بك أحد الفريق قريبًا بإذن الله.</p>
                @else
                    <form wire:submit="requestCallback" class="flex flex-col gap-2">
                        <p class="text-xs text-gray-500">اترك اسمك ورقمك وسنتصل بك. نرفق المحادثة مع طلبك ليعرف الفريق سؤالك.</p>
                        <input type="text" wire:model="name" placeholder="الاسم" autocomplete="name"
                            class="rounded-xl border border-gray-200 px-3 py-2 outline-none focus:border-[#498E49]">
                        @error('name')
                            <p class="text-xs text-red-500">{{ $message }}</p>
                        @enderror
                        <input type="tel" inputmode="tel" wire:model="phone" placeholder="05XXXXXXXX" dir="ltr" autocomplete="tel"
                            class="rounded-xl border border-gray-200 px-3 py-2 text-right outline-none focus:border-[#498E49]">
                        @error('phone')
                            <p class="text-xs text-red-500">{{ $message }}</p>
                        @enderror
                        <button type="submit" wire:loading.attr="disabled" wire:target="requestCallback"
                            class="rounded-xl bg-[#498E49] px-4 py-2 font-bold text-white hover:bg-[#3c763c] disabled:opacity-60">
                            اطلب اتصالًا
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <div class="flex gap-2 border-t border-gray-100 px-3 pt-2 text-xs">
            <a href="{{ $this->whatsappUrl() }}" target="_blank" rel="noopener noreferrer"
                class="rounded-full bg-[#25D366]/10 px-3 py-1.5 font-bold text-[#1a9a4b] hover:bg-[#25D366]/20">واتساب</a>
            <button type="button" x-on:click="showCallback()"
                class="rounded-full bg-gray-100 px-3 py-1.5 font-bold text-gray-600 hover:bg-gray-200">اطلب اتصالًا</button>
        </div>

        <form x-on:submit.prevent="submit()" class="flex items-end gap-2 px-3 pb-3 pt-2">
            <label for="site-chat-draft" class="sr-only">سؤالك</label>
            <textarea id="site-chat-draft" wire:model="draft" x-on:keydown.enter="submitOnEnter($event)" rows="1"
                maxlength="{{ \App\Livewire\SiteChat::MESSAGE_LIMIT }}" placeholder="اكتب سؤالك…"
                class="max-h-28 flex-1 resize-none rounded-xl border border-gray-200 px-3 py-2 text-sm outline-none focus:border-[#498E49]"></textarea>
            <button type="submit" x-bind:disabled="busy" aria-label="إرسال"
                class="rounded-xl bg-[#498E49] p-2.5 text-white hover:bg-[#3c763c] disabled:opacity-50">
                <svg class="h-5 w-5 -scale-x-100" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" />
                </svg>
            </button>
        </form>
        @error('draft')
            <p class="px-4 pb-2 text-xs text-red-500">{{ $message }}</p>
        @enderror
        <p class="px-4 pb-2 text-[11px] text-gray-400">
            الردود آلية وقد تخطئ. لا تكتب بيانات حساسة.
            <a href="{{ route('privacy-policy') }}" class="underline">الخصوصية</a>
        </p>
    </section>
</div>
