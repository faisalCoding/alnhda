@extends('admin.layouts.guest')

@section('title', 'السماح بالوصول')

@section('content')
    <h1 class="mb-1 text-xl font-extrabold">السماح لـ {{ $client->name }}</h1>
    <p class="mb-6 text-sm text-zinc-500 dark:text-zinc-400">
        يطلب هذا التطبيق التحكم بالموقع باسمك ({{ $user->email }}).
    </p>

    <div class="mb-6 rounded-xl bg-zinc-100 px-4 py-3 text-sm leading-7 dark:bg-zinc-800">
        <p class="mb-2 font-bold">سيتمكن من:</p>
        <ul class="list-disc ps-5">
            <li>قراءة الإحصاءات والزيارات والمقالات والأسئلة الشائعة وصفحات SEO.</li>
            <li>قراءة نصوص طلبات التواصل، دون الأسماء وأرقام الجوال والبريد.</li>
            <li>نشر وتعديل المقالات والأسئلة الشائعة وعناوين البحث مباشرة على الموقع.</li>
        </ul>
        <p class="mt-2 text-zinc-500 dark:text-zinc-400">لا يستطيع حذف أي شيء.</p>
    </div>

    <div class="flex gap-3">
        <form method="POST" action="{{ route('passport.authorizations.approve') }}" class="flex-1">
            @csrf
            <input type="hidden" name="state" value="{{ $request->state }}">
            <input type="hidden" name="client_id" value="{{ $client->getKey() }}">
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            <button type="submit"
                class="w-full rounded-xl bg-primary-500 px-4 py-3 text-sm font-extrabold text-white transition hover:bg-primary-600 focus:outline-none focus:ring-2 focus:ring-primary-500/40">
                السماح
            </button>
        </form>

        <form method="POST" action="{{ route('passport.authorizations.deny') }}" class="flex-1">
            @csrf
            @method('DELETE')
            <input type="hidden" name="state" value="{{ $request->state }}">
            <input type="hidden" name="client_id" value="{{ $client->getKey() }}">
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            <button type="submit"
                class="w-full rounded-xl border border-zinc-300 px-4 py-3 text-sm font-extrabold transition hover:bg-zinc-100 dark:border-zinc-700 dark:hover:bg-zinc-800">
                رفض
            </button>
        </form>
    </div>
@endsection
