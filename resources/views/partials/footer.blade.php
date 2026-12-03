<footer class="bg-zinc-50 border-t border-zinc-200 mt-20 bg-cover bg-center bg-no-repeat"
    style="background-image: url('/img/footerbg.webp');" dir="rtl">
    <div class="max-w-7xl mx-auto px-6 py-12 lg:py-16">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-8 lg:gap-12">

            {{-- Brand Section --}}
            <div class="lg:col-span-4 flex flex-col items-center md:items-start text-center md:text-right space-y-6">
                <img src="/img/alnhda-logo.webp" alt="النهضة العقارية" class="h-24 w-auto object-contain" width="408" height="182">
                <p class="text-zinc-600 text-sm leading-relaxed max-w-sm">
                    اشترك في نشرتنا البريدية للحصول على آخر التحديثات والعروض العقارية المميزة مباشرة إلى بريدك
                    الإلكتروني.
                </p>
                @livewire('newsletter-subscription')
            </div>

            {{-- Quick Links --}}
            <div class="lg:col-span-2 flex flex-col items-center md:items-start text-center md:text-right">
                <h3 class="text-zinc-900 font-bold text-lg mb-6 relative inline-block">
                    روابط سريعة
                    <span class="absolute -bottom-2 right-0 w-1/2 h-1 bg-[#498E49] rounded-full"></span>
                </h3>
                <ul class="space-y-4">
                    <li>
                        <a href="{{ route('welcome') }}"
                            class="text-zinc-600 hover:text-[#498E49] transition-colors duration-300 flex items-center gap-2 group">
                            <span
                                class="block w-1.5 h-1.5 rounded-full bg-zinc-300 group-hover:bg-[#498E49] transition-colors"></span>
                            الرئيسية
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('about-us') }}"
                            class="text-zinc-600 hover:text-[#498E49] transition-colors duration-300 flex items-center gap-2 group">
                            <span
                                class="block w-1.5 h-1.5 rounded-full bg-zinc-300 group-hover:bg-[#498E49] transition-colors"></span>
                            عن كيان النهضة العقارية
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('projects') }}"
                            class="text-zinc-600 hover:text-[#498E49] transition-colors duration-300 flex items-center gap-2 group">
                            <span
                                class="block w-1.5 h-1.5 rounded-full bg-zinc-300 group-hover:bg-[#498E49] transition-colors"></span>
                            المشاريع
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('articles') }}"
                            class="text-zinc-600 hover:text-[#498E49] transition-colors duration-300 flex items-center gap-2 group">
                            <span
                                class="block w-1.5 h-1.5 rounded-full bg-zinc-300 group-hover:bg-[#498E49] transition-colors"></span>
                            المقالات
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('contact-us') }}"
                            class="text-zinc-600 hover:text-[#498E49] transition-colors duration-300 flex items-center gap-2 group">
                            <span
                                class="block w-1.5 h-1.5 rounded-full bg-zinc-300 group-hover:bg-[#498E49] transition-colors"></span>
                            اتصل بنا
                        </a>
                    </li>
                </ul>
            </div>

            {{-- Contact Info & Social --}}
            <div class="lg:col-span-3 flex flex-col items-center md:items-start text-center md:text-right">
                <h3 class="text-zinc-900 font-bold text-lg mb-6 relative inline-block">
                    تواصل معنا
                    <span class="absolute -bottom-2 right-0 w-1/2 h-1 bg-[#498E49] rounded-full"></span>
                </h3>
                <ul class="space-y-4 mb-8">
                    <li class="flex items-center gap-3 text-zinc-600 justify-center md:justify-start">
                        <svg class="w-5 h-5 text-[#498E49]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                        </svg>
                        <a href="tel:966564364261" class="dir-ltr hover:text-[#498E49] transition-colors">056 436
                            4261</a>
                    </li>
                    <li class="flex items-center gap-3 text-zinc-600 justify-center md:justify-start">
                        <svg class="w-5 h-5 text-[#498E49]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                        <a href="mailto:info@kayanalnhda.com"
                            class="hover:text-[#498E49] transition-colors">info@kayanalnhda.com</a>
                    </li>
                    <li class="flex items-center gap-3 text-zinc-600 justify-center md:justify-start">
                        <svg class="w-5 h-5 text-[#498E49]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>جدة، المملكة العربية السعودية</span>
                    </li>
                </ul>

                <x-social-links />
            </div>

            {{-- Map Section --}}
            <div class="lg:col-span-3">
                <div class="w-full h-48  min-h-[200px] rounded-2xl overflow-hidden shadow-sm border border-zinc-200">
                    <iframe
                        src="https://maps.google.com/maps?q=جامع%20الانصار%20حي%20الواحة%20جدة@21.5660262,39.2480873&z=15&output=embed&z=17"
                        title="موقع كيان النهضة العقارية على خريطة جوجل"
                        width="600" height="600" style="border:0;" allowfullscreen="" loading="lazy" z=6
                        referrerpolicy="no-referrer-when-downgrade"></iframe>
                </div>
            </div>

        </div>

        {{-- Bottom Bar --}}
        <div class="mt-12 pt-8 border-t border-zinc-200 space-y-8">

            {{-- Ministry of Commerce credential. The logo artwork is white, so the
                 whole badge sits on a dark plate to stay legible on this light footer. --}}
            <div class="flex flex-wrap items-stretch justify-center gap-4">
                <div
                    class="inline-flex flex-col items-center gap-2 rounded-xl bg-zinc-800 px-4 py-3 sm:flex-row sm:gap-5 sm:px-5">
                    <img src="{{ asset('img/ministry-of-commerce.svg') }}" alt="شعار وزارة التجارة"
                        class="h-8 w-auto sm:h-9" width="188" height="65" loading="lazy">
                    <span class="hidden w-px self-stretch bg-white/15 sm:block"></span>
                    <div class="text-center sm:text-right">
                        <p class="text-xs text-zinc-400">الرقم الموحد للشركة</p>
                        <p class="text-base font-bold tracking-widest text-white sm:text-lg" dir="ltr">7025720975</p>
                    </div>
                </div>

                {{-- The FAL licence is issued by REGA, not the Ministry of Commerce, so it
                     carries its own plate. That plate is white because this artwork is
                     coloured on a solid white ground, the inverse of the ministry's. --}}
                <div
                    class="inline-flex flex-col items-center gap-2 rounded-xl border border-zinc-200 bg-white px-4 py-3 sm:flex-row sm:gap-5 sm:px-5">
                    <img src="{{ asset('img/fal.webp') }}" alt="شعار رخصة فال من الهيئة العامة للعقار"
                        class="h-6 w-auto sm:h-7" width="714" height="136" loading="lazy">
                    <span class="hidden w-px self-stretch bg-zinc-200 sm:block"></span>
                    <div class="text-center sm:text-right">
                        <p class="text-xs text-zinc-600">رقم رخصة فال</p>
                        <p class="text-base font-bold tracking-widest text-zinc-900 sm:text-lg" dir="ltr">1200019224</p>
                    </div>
                </div>
            </div>

            <div
                class="flex flex-col md:flex-row justify-between items-center gap-4 text-center md:text-right">
                <div class="flex gap-6 text-sm text-zinc-500">
                    <a href="{{ route('privacy-policy') }}" class="hover:text-[#498E49] transition-colors">سياسة
                        الخصوصية</a>
                    <a href="{{ route('terms-of-use') }}" class="hover:text-[#498E49] transition-colors">شروط الاستخدام</a>
                    <button type="button" data-cookie-settings
                        class="cursor-pointer hover:text-[#498E49] transition-colors">إعدادات الكوكيز</button>
                </div>
                <p class="text-zinc-500 text-sm">
                    جميع الحقوق محفوظة للنهضة العقارية © {{ date('Y') }}
                </p>
            </div>
        </div>
    </div>
</footer>
