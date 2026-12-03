{{-- Asks before any analytics or advertising cookie is set. Hidden until the
     script finds no recorded choice, and reopened by any element marked
     data-cookie-settings (the footer link), so a visitor can change their mind. --}}
<div id="cookie-consent" hidden role="dialog" aria-live="polite" aria-labelledby="cookie-consent-title"
    class="fixed inset-x-3 bottom-3 z-[60] mx-auto max-w-3xl rounded-2xl border border-zinc-200 bg-white p-5 shadow-2xl md:inset-x-6 md:bottom-6"
    dir="rtl">
    <div class="flex flex-col gap-4 md:flex-row md:items-center">
        <div class="flex-1 text-sm leading-relaxed text-zinc-600">
            <p id="cookie-consent-title" class="mb-1 text-base font-bold text-zinc-900">ملفات تعريف الارتباط</p>
            <p>
                نستخدم ملفات ضرورية لتشغيل الموقع، ونودّ بموافقتك استخدام أدوات تحليل وإعلانات من Google لفهم زيارات
                الموقع وتحسينه، وقد تُعالَج بياناتها خارج المملكة. لن نفعّلها إلا إذا وافقت، ويمكنك تغيير اختيارك في أي
                وقت. التفاصيل في <a href="{{ route('privacy-policy') }}" class="font-medium text-[#498E49] underline">سياسة
                    الخصوصية</a>.
            </p>
        </div>
        <div class="flex shrink-0 gap-3">
            <button type="button" data-cookie-accept
                class="flex-1 cursor-pointer rounded-xl bg-[#498E49] px-5 py-2.5 text-sm font-bold text-white transition-colors hover:bg-[#3d7a3d] md:flex-none">
                موافق
            </button>
            <button type="button" data-cookie-reject
                class="flex-1 cursor-pointer rounded-xl border border-zinc-300 bg-white px-5 py-2.5 text-sm font-bold text-zinc-700 transition-colors hover:bg-zinc-50 md:flex-none">
                رفض
            </button>
        </div>
    </div>
</div>

<script nonce="{{ Vite::cspNonce() }}">
    (function (d) {
        var banner = d.getElementById('cookie-consent');
        var consent = window.siteConsent;

        if (! banner || ! consent) {
            return;
        }

        function close() {
            banner.hidden = true;
        }

        banner.querySelector('[data-cookie-accept]').addEventListener('click', function () {
            consent.accept();
            close();
        });

        banner.querySelector('[data-cookie-reject]').addEventListener('click', function () {
            consent.reject();
            close();
        });

        d.addEventListener('click', function (event) {
            if (event.target.closest('[data-cookie-settings]')) {
                event.preventDefault();
                banner.hidden = false;
            }
        });

        if (consent.choice() === null) {
            banner.hidden = false;
        }
    })(document);
</script>
