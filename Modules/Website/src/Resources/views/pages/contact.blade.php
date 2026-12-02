@extends('website::layouts.app')

@section('title', 'Contact Us — Dawat')

@section('content')
<div class="bg-black">
    {{-- Contact hero --}}
    <section class="relative flex min-h-[460px] items-center justify-center overflow-hidden px-5 pb-24 pt-32 text-center md:min-h-[clamp(510px,36vw,700px)] md:pb-28">
        <img {!! \Modules\Website\Support\WebsiteImages::attributes('website/images/e4c902957ed634404076ae416d26b967b43bc0f4.jpg', '(max-width: 1023px) 1600px, 100vw', 1600) !!}
             alt="A table filled with Dawat dishes"
             class="absolute inset-0 h-full w-full object-cover object-center"
             loading="eager" decoding="async" fetchpriority="high">
        <div class="absolute inset-0 bg-black/65"></div>
        <div class="absolute inset-0 bg-gradient-to-b from-black/40 via-black/40 to-black"></div>

        <div class="relative z-10 mx-auto max-w-[900px] -translate-y-6 md:-translate-y-20">
            <h1 data-aos="fade-down" class="font-newyork text-[44px] font-normal leading-tight text-white sm:text-5xl md:text-[64px]">Contact us</h1>
            <p data-aos="fade-up" data-aos-delay="200" class="mx-auto mt-5 max-w-[850px] font-urbanist text-[15px] leading-relaxed text-white/90 sm:text-lg md:text-[20px]">
                Planning a big event or want to bring your restaurant onto Dawat? Whether you have a question
about a bulk order or about partnering with us, our team is happy to help.
            </p>
        </div>
    </section>

    <section class="relative z-10 mx-auto -mt-28 w-[92%] max-w-[1096px] md:-mt-52">
        {{-- Contact form and dining photo --}}
        <div class="grid overflow-hidden rounded-[22px] bg-white p-3 text-[#171717] shadow-2xl sm:p-6 md:grid-cols-2 md:gap-8 md:rounded-[24px] md:p-10">
            <form id="contact-form" class="flex flex-col gap-3 sm:gap-5" action="{{ route('website.contact.store') }}" method="post">
                @csrf
                @if (session('contact_success'))
                    <p role="status" class="rounded-lg bg-green-50 p-3 text-sm text-green-800">{{ session('contact_success') }}</p>
                @endif
                @if ($errors->any())
                    <div role="alert" class="rounded-lg bg-red-50 p-3 text-sm text-red-800">
                        <ul class="list-inside list-disc">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <div data-aos="fade-right" class="grid grid-cols-2 gap-2 sm:gap-5">
                    <label class="block">
                        <span class="mb-1.5 block font-urbanist text-[10px] font-semibold uppercase tracking-wide text-black/45 sm:mb-2 sm:text-sm">First name <span class="text-red-500">*</span></span>
                        <input type="text" name="first_name" value="{{ old('first_name') }}" maxlength="100" autocomplete="given-name" placeholder="Your first name" pattern=".*\S.*" title="Please enter your first name." required
                               class="h-10 w-full rounded-lg border border-black/15 bg-white px-3 font-urbanist text-[12px] text-black outline-none transition placeholder:text-black/35 focus:border-[#FF6210] focus:ring-2 focus:ring-[#FF6210]/15 sm:h-12 sm:rounded-xl sm:px-4 sm:text-[15px]">
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block font-urbanist text-[10px] font-semibold uppercase tracking-wide text-black/45 sm:mb-2 sm:text-sm">Last name <span class="text-red-500">*</span></span>
                        <input type="text" name="last_name" value="{{ old('last_name') }}" maxlength="100" autocomplete="family-name" placeholder="Your last name" pattern=".*\S.*" title="Please enter your last name." required
                               class="h-10 w-full rounded-lg border border-black/15 bg-white px-3 font-urbanist text-[12px] text-black outline-none transition placeholder:text-black/35 focus:border-[#FF6210] focus:ring-2 focus:ring-[#FF6210]/15 sm:h-12 sm:rounded-xl sm:px-4 sm:text-[15px]">
                    </label>
                </div>

                <label data-aos="fade-right" data-aos-delay="100" class="block">
                    <span class="mb-1.5 block font-urbanist text-[10px] font-semibold uppercase tracking-wide text-black/45 sm:mb-2 sm:text-sm">Email address <span class="text-red-500">*</span></span>
                    <input type="email" name="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" placeholder="you@example.com" required
                           class="h-10 w-full rounded-lg border border-black/15 bg-white px-3 font-urbanist text-[12px] text-black outline-none transition placeholder:text-black/35 focus:border-[#FF6210] focus:ring-2 focus:ring-[#FF6210]/15 sm:h-12 sm:rounded-xl sm:px-4 sm:text-[15px]">
                </label>

                <label data-aos="fade-right" data-aos-delay="200" class="block">
                    <span class="mb-1.5 block font-urbanist text-[10px] font-semibold uppercase tracking-wide text-black/45 sm:mb-2 sm:text-sm">Message <span class="text-red-500">*</span></span>
                    <textarea name="message" maxlength="10000" rows="4" placeholder="Tell us how we can help" required
                              class="scrollbar-hide min-h-[100px] w-full resize-y rounded-lg border border-black/15 bg-white px-3 py-2 font-urbanist text-[12px] text-black outline-none transition placeholder:text-black/35 focus:border-[#FF6210] focus:ring-2 focus:ring-[#FF6210]/15 sm:min-h-[140px] sm:rounded-xl sm:px-4 sm:py-3 sm:text-[15px]">{{ old('message') }}</textarea>
                </label>

                <label data-aos="fade-up" data-aos-delay="300" class="flex cursor-pointer items-start gap-2 font-urbanist text-[12px] leading-snug text-black sm:gap-3 sm:text-[16px]">
                    <span class="relative mt-0.5 h-4 w-4 shrink-0 sm:h-5 sm:w-5">
                        <input type="checkbox" name="terms" value="1" @checked(old('terms')) required class="peer h-4 w-4 appearance-none rounded-[4px] border border-black/25 bg-white checked:border-[#FF6210] checked:bg-[#FF6210] focus:outline-none focus:ring-2 focus:ring-[#FF6210]/30 sm:h-5 sm:w-5">
                        <svg class="pointer-events-none absolute inset-0 hidden h-4 w-4 text-white peer-checked:block sm:h-5 sm:w-5" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="m5 10 3.2 3.2L15 6.8" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>
                   <span>
                        I agree to the <a href="{{ route('website.terms-and-conditions') }}"target="_blank"class="text-primary underline hover:opacity-80">Terms and Conditions</a>
                    </span>
                </label>

                @if (app(\Modules\GeneralSetting\Services\CaptchaSettings::class)->enabled())
                    <div data-aos="fade-up" data-aos-delay="350" class="g-recaptcha" data-sitekey="{{ app(\Modules\GeneralSetting\Services\CaptchaSettings::class)->siteKey() }}"></div>
                    @error('g-recaptcha-response')
                        <p class="font-urbanist text-sm text-red-600">{{ $message }}</p>
                    @enderror
                @endif

                <button data-aos="zoom-in" data-aos-delay="400" type="submit" class="h-10 rounded-full bg-[#FF6210] px-6 font-urbanist text-sm font-semibold text-white transition hover:bg-[#e9550b] focus:outline-none focus:ring-4 focus:ring-[#FF6210]/25 sm:h-12 sm:text-base">
                    Submit
                </button>
            </form>

            <div data-aos="zoom-in" data-aos-delay="250" class="mt-6 aspect-[504/584] overflow-hidden rounded-[18px] md:mt-0 md:h-auto md:min-h-0">
                <img {!! \Modules\Website\Support\WebsiteImages::attributes('website/images/young-people-enjoying-street-food 1.png', '(min-width: 768px) 50vw, 90vw', 960) !!}
                     alt="Friends enjoying street food together"
                     class="h-full w-full object-cover object-center"
                     loading="lazy" decoding="async">
            </div>
        </div>

        {{-- Contact details strip --}}
        <div class="mt-8 grid gap-5 rounded-2xl border border-white/20 px-5 py-6 sm:grid-cols-2 sm:px-7 md:mt-9 md:grid-cols-[1fr_1fr_auto] md:items-stretch md:gap-0 md:px-6 md:py-5">
            @if($companyEmail !== '')
            <a data-aos="fade-up" href="mailto:{{ $companyEmail }}" class="grid min-w-0 grid-cols-[40px_minmax(0,1fr)] grid-rows-[24px_minmax(40px,auto)] gap-x-4 gap-y-2 md:border-r md:border-white/30 md:py-2 md:pr-8">
                <span class="row-start-2 flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-white/10 bg-white/[0.06] text-white/80" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3.5" y="5" width="17" height="14" rx="2.5"/><path d="m4.5 7 7.5 6 7.5-6"/></svg>
                </span>
                <span class="col-start-2 row-start-1 font-urbanist text-base leading-6 text-white" data-contact-heading>Email</span>
                <span class="col-start-2 row-start-2 flex min-h-10 items-center break-all font-urbanist text-sm text-white/45" data-contact-value>{{ $companyEmail }}</span>
            </a>

            @endif

            @if($companyPhoneHref !== '')
            <a data-aos="fade-up" data-aos-delay="120" href="tel:{{ $companyPhoneHref }}" class="grid min-w-0 grid-cols-[40px_minmax(0,1fr)] grid-rows-[24px_minmax(40px,auto)] gap-x-4 gap-y-2 md:border-r md:border-white/30 md:px-8 md:py-2">
                <span class="row-start-2 flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-white/10 bg-white/[0.06] text-white/80" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M7 3.5h3l1.5 4-2 1.5a15 15 0 0 0 5.5 5.5l1.5-2 4 1.5v3c0 1.1-.9 2-2 2C10.5 21 3 13.5 3 5.5c0-1.1.9-2 2-2h2Z"/></svg>
                </span>
                <span class="col-start-2 row-start-1 font-urbanist text-base leading-6 text-white" data-contact-heading>Phone</span>
                <span class="col-start-2 row-start-2 flex min-h-10 items-center break-all font-urbanist text-sm text-white/45" data-contact-value>{{ $companyPhone }}</span>
            </a>

            @endif

            @php
                $storedContactSocialLinks = fn_get_setting('general.social_links', []);
                $contactSocialLinks = collect(is_array($storedContactSocialLinks) ? $storedContactSocialLinks : [])
                    ->filter(fn ($link) => is_array($link) && is_string($link['type'] ?? null) && is_string($link['url'] ?? null))
                    ->map(fn ($link) => ['type' => trim($link['type']), 'url' => trim($link['url'])])
                    ->filter(fn ($link) => $link['type'] !== '' && filter_var($link['url'], FILTER_VALIDATE_URL)
                        && in_array(strtolower((string) parse_url($link['url'], PHP_URL_SCHEME)), ['http', 'https'], true))
                    ->values()->all();
            @endphp
            @if($contactSocialLinks)
                <div data-aos="fade-up" data-aos-delay="240" class="grid min-w-0 grid-rows-[24px_minmax(40px,auto)] gap-2 border-t border-white/15 pt-5 sm:col-span-2 md:col-span-1 md:max-w-xs md:border-0 md:pl-8 md:py-2">
                    <span class="font-urbanist text-base leading-6 text-white" data-contact-heading>Follow us</span>
                    <nav aria-label="Follow us on social media" data-contact-value class="flex min-h-10 flex-wrap items-center gap-3">
                        @foreach($contactSocialLinks as $socialLink)
                            <a href="{{ $socialLink['url'] }}" target="_blank" rel="noopener noreferrer" title="{{ $socialLink['type'] }}" aria-label="Follow us on {{ $socialLink['type'] }} (opens in a new tab)" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-white/10 text-white transition hover:border-white/40">
                                @if(view()->exists('website::components.social-icon'))
                                    @include('website::components.social-icon', ['type' => $socialLink['type']])
                                @else
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M10 13a5 5 0 0 0 7 .5l3-3a5 5 0 0 0-7-7l-2 2M14 11a5 5 0 0 0-7-.5l-3 3a5 5 0 0 0 7 7l2-2"/></svg>
                                @endif
                            </a>
                        @endforeach
                    </nav>
                </div>
            @endif
        </div>
    </section>

    <div class="h-24 md:h-28"></div>
</div>
@endsection

@section('scripts')
    <script>
        const contactForm = document.getElementById('contact-form');
        const normalizeContactField = (field) => {
            field.value = field.name === 'email'
                ? field.value.trim()
                : field.value.replace(/\s+/gu, ' ').trim();
        };

        contactForm.querySelectorAll('[name="first_name"], [name="last_name"], [name="email"]').forEach((field) => {
            field.addEventListener('blur', () => normalizeContactField(field));
        });

        contactForm.addEventListener('submit', () => {
            contactForm.querySelectorAll('[name="first_name"], [name="last_name"], [name="email"]').forEach(normalizeContactField);
        });
    </script>
    @if (app(\Modules\GeneralSetting\Services\CaptchaSettings::class)->enabled())
        <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    @endif
@endsection
