{{-- A writing-assistant box inside a form. Reads and writes the `ai` state
     of the page component it sits in ({ enabled, brief, busy, error }).
     Without a placeholder it is a button alone, for forms whose own fields
     already say what to write. --}}
<div x-show="ai.enabled" x-cloak
    class="rounded-2xl border border-primary-500/30 bg-primary-500/5 p-4 dark:border-primary-500/20">
    <div class="mb-2 flex items-center gap-2">
        <svg class="h-4 w-4 text-primary-600 dark:text-primary-300" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round"
                d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
        </svg>
        <h3 class="text-sm font-extrabold">{{ $title }}</h3>
    </div>
    <p class="mb-3 text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">{{ $hint }}</p>

    <div class="flex flex-col gap-2 sm:flex-row">
        @isset($placeholder)
            <textarea x-model="ai.brief" rows="2" placeholder="{{ $placeholder }}"
                class="flex-1 rounded-xl border border-zinc-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-primary-500 dark:border-zinc-700 dark:bg-zinc-800"></textarea>
        @endisset
        <button type="button" @click="{{ $action }}" :disabled="ai.busy || !$store.sync.online"
            class="flex shrink-0 items-center justify-center gap-1.5 rounded-xl bg-primary-500 px-4 py-2 text-sm font-extrabold text-white hover:bg-primary-600 disabled:opacity-50">
            <span x-show="!ai.busy">{{ $button ?? 'اكتب المسودة' }}</span>
            <span x-show="ai.busy" x-cloak>يكتب المساعد…</span>
        </button>
    </div>

    <p x-show="!$store.sync.online" x-cloak class="mt-2 text-xs font-bold text-amber-600 dark:text-amber-400">المساعد يحتاج اتصالًا بالإنترنت.</p>
    <p x-show="ai.error" x-cloak class="mt-2 text-xs font-medium text-red-500" x-text="ai.error"></p>
    <p class="mt-2 text-[11px] text-zinc-400">راجع المسودة قبل الحفظ: قد يخطئ المساعد، والأرقام الناقصة تظهر بعلامة [يُستكمل].</p>
</div>
