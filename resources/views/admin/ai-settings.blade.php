@extends('admin.layouts.panel')

@section('title', 'المساعد الذكي')
@section('heading', 'المساعد الذكي')

@php
    $input = 'w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm outline-none transition focus:border-primary-500 focus:ring-2 focus:ring-primary-500/30 dark:border-zinc-700 dark:bg-zinc-800';
    $label = 'mb-1.5 block text-sm font-bold';
    $hint = 'mt-1 text-xs text-zinc-500 dark:text-zinc-400';
    $error = 'mt-1 text-xs font-medium text-red-500';
    $ghost = 'inline-flex items-center gap-1.5 rounded-xl border border-zinc-300 px-3.5 py-2 text-sm font-bold text-zinc-600 transition hover:bg-zinc-100 disabled:opacity-50 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800';
    $primary = 'inline-flex items-center gap-1.5 rounded-xl bg-primary-500 px-4 py-2 text-sm font-bold text-white transition hover:bg-primary-600 disabled:opacity-50';
    $card = 'rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900';
@endphp

@section('content')
    <div x-data="aiSettingsPage()" class="mx-auto max-w-3xl space-y-5">

        <p x-show="error" x-cloak
            class="rounded-xl bg-red-50 px-4 py-3 text-sm font-medium text-red-600 dark:bg-red-900/30 dark:text-red-300"
            x-text="error"></p>

        <div x-show="loading" class="py-16 text-center text-sm text-zinc-400">جارٍ التحميل…</div>

        <template x-if="!loading">
            <div class="space-y-5">

                {{-- الحالة الآن --}}
                <div class="{{ $card }} space-y-2">
                    <p class="text-sm">
                        يعمل المساعد الآن على
                        <b x-text="providers.find(p => p.name === effective.provider)?.label ?? effective.provider"></b>
                        بالموديل <code dir="ltr" class="rounded bg-zinc-100 px-1.5 py-0.5 text-xs dark:bg-zinc-800" x-text="effective.model"></code>.
                    </p>
                    <p x-show="!effective.has_key" x-cloak
                        class="rounded-xl bg-amber-50 px-4 py-3 text-sm font-medium text-amber-700 dark:bg-amber-900/30 dark:text-amber-300">
                        لا يوجد مفتاح لهذا المزوّد في ملف ‎.env على الخادم، لذلك كل المساعدات متوقفة حتى يُضاف.
                    </p>
                </div>

                {{-- المزوّد والموديل --}}
                <div class="{{ $card }} space-y-4">
                    <h2 class="text-base font-extrabold">المزوّد والموديل</h2>

                    <div>
                        <span class="{{ $label }}">المزوّد</span>
                        <div class="grid gap-2 sm:grid-cols-2">
                            <template x-for="provider in providers" :key="provider.name">
                                <button type="button" @click="chooseProvider(provider.name)"
                                    :class="(form.provider || env.provider) === provider.name ? 'border-primary-500 ring-2 ring-primary-500/30' : 'border-zinc-300 dark:border-zinc-700'"
                                    class="flex flex-col items-start gap-1 rounded-xl border px-4 py-3 text-start transition hover:bg-zinc-50 dark:hover:bg-zinc-800">
                                    <span class="text-sm font-bold" x-text="provider.label"></span>
                                    <span class="text-xs" :class="provider.has_key ? 'text-green-600 dark:text-green-400' : 'text-zinc-400'"
                                        x-text="provider.has_key ? 'المفتاح موجود على الخادم' : 'لا يوجد مفتاح على الخادم'"></span>
                                </button>
                            </template>
                        </div>
                        <p class="{{ $hint }}">
                            المفاتيح تبقى في ملف ‎.env على الخادم ولا تُحفظ هنا (GEMINI_API_KEY و ANTHROPIC_API_KEY).
                            <button type="button" x-show="form.provider" class="font-bold text-primary-600 underline" @click="form.provider = ''; form.model = ''">الرجوع إلى إعداد الخادم</button>
                        </p>
                        <p class="{{ $error }}" x-show="formErrors.provider" x-text="formErrors.provider?.[0]"></p>
                    </div>

                    <div>
                        <label for="ai-model" class="{{ $label }}">الموديل</label>
                        <input id="ai-model" type="text" dir="ltr" list="ai-model-suggestions" class="{{ $input }}"
                            x-model="form.model" :placeholder="chosenProvider()?.env_model ?? ''" autocomplete="off">
                        <datalist id="ai-model-suggestions">
                            <template x-for="model in chosenProvider()?.models ?? []" :key="model">
                                <option :value="model"></option>
                            </template>
                        </datalist>
                        <p class="{{ $hint }}">اتركه فارغًا لاستخدام الموديل الافتراضي، أو اختر من القائمة، أو اكتب اسم أي موديل آخر كما يظهر عند المزوّد.</p>
                        <p class="{{ $error }}" x-show="formErrors.model" x-text="formErrors.model?.[0]"></p>
                    </div>

                    <p x-show="(form.provider || env.provider) === 'gemini'"
                        class="rounded-xl bg-zinc-50 px-4 py-3 text-xs leading-6 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                        في الباقة المجانية من Google AI Studio قد تستخدم Google ما يُرسَل إليها لتحسين خدماتها، وقد يطّلع عليه مراجعون.
                        لذلك يُفضَّل ألا يكتب الزوار بيانات حساسة في المحادثة، ويمكنك إيقاف محادثة الزوار وحدها من الأسفل.
                    </p>
                </div>

                {{-- التشغيل والإيقاف --}}
                <div class="{{ $card }} space-y-4">
                    <h2 class="text-base font-extrabold">المساعدات</h2>

                    <template x-for="item in switches" :key="item.key">
                        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-zinc-100 pb-4 last:border-0 last:pb-0 dark:border-zinc-800">
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-bold" x-text="item.label"></p>
                                <p class="{{ $hint }}" x-text="item.hint"></p>
                                <p class="mt-1 text-xs font-bold"
                                    :class="effective[item.key] ? 'text-green-600 dark:text-green-400' : 'text-zinc-400'"
                                    x-text="effective[item.key] ? 'يعمل الآن' : 'متوقف الآن'"></p>
                            </div>
                            <select class="{{ $input }} w-auto" :value="switchValue(item.key)" @change="setSwitch(item.key, $event.target.value)">
                                <option value="" x-text="'كما في الخادم (' + (env[item.key] ? 'مفعّل' : 'متوقف') + ')'"></option>
                                <option value="on">مفعّل</option>
                                <option value="off">متوقف</option>
                            </select>
                        </div>
                    </template>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <button type="button" class="{{ $primary }}" @click="save()" :disabled="saving">
                        <span x-text="saving ? 'جارٍ الحفظ…' : 'حفظ'"></span>
                    </button>
                    <button type="button" class="{{ $ghost }}" @click="test()" :disabled="testing || saving">
                        <span x-text="testing ? 'جارٍ الاختبار…' : 'اختبار الاتصال'"></span>
                    </button>
                    <span x-show="saved" x-cloak class="text-sm font-bold text-green-600 dark:text-green-400">تم الحفظ.</span>
                </div>
                <p class="{{ $hint }}">«اختبار الاتصال» يرسل سؤالًا قصيرًا بالإعدادات المحفوظة، فاحفظ أولًا إن غيّرت شيئًا.</p>

                <p x-show="testResult" x-cloak class="rounded-xl px-4 py-3 text-sm font-medium"
                    :class="testResult?.ok ? 'bg-green-50 text-green-700 dark:bg-green-900/30 dark:text-green-300' : 'bg-red-50 text-red-600 dark:bg-red-900/30 dark:text-red-300'"
                    x-text="testResult?.ok ? ('وصل الرد من ' + testResult.model + ': ' + testResult.reply) : testResult?.message"></p>
            </div>
        </template>
    </div>
@endsection
