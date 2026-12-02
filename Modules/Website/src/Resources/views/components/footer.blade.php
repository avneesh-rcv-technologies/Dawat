{{--
    Footer Component — Dawat Website
    Matches Figma Frame 2147229043 & Frame 2147228313
--}}
<footer data-aos="fade-up" class="bg-black border-t border-white/20 font-outfit relative z-10 pt-10 md:pt-20 pb-6 md:pb-12">
    <div class="max-w-[1500px] mx-auto px-4 md:px-6">

        {{-- Main Footer Body --}}
        <div class="flex flex-col lg:flex-row justify-between items-start gap-8 lg:gap-8 pb-8 md:pb-16">

            {{-- Left Column: Logo & Socials (Frame 2147227841) --}}
            <div class="flex min-w-0 flex-col gap-5 md:gap-10 lg:max-w-sm">
                {{-- Logo --}}
                @php
                    $footerCompanyLogo = fn_get_image('company_logo', 0)['url'] ?? null;
                    $footerCompanyName = fn_get_setting('general.company.name') ?: 'Dawat';
                    $storedFooterSocialLinks = fn_get_setting('general.social_links', []);
                    $footerSocialLinks = collect(is_array($storedFooterSocialLinks) ? $storedFooterSocialLinks : [])
                        ->filter(fn ($link) => is_array($link) && is_string($link['type'] ?? null) && is_string($link['url'] ?? null))
                        ->map(fn ($link) => ['type' => trim($link['type']), 'url' => trim($link['url'])])
                        ->filter(fn ($link) => $link['type'] !== '' && filter_var($link['url'], FILTER_VALIDATE_URL)
                            && in_array(strtolower((string) parse_url($link['url'], PHP_URL_SCHEME)), ['http', 'https'], true))
                        ->values()->all();
                    $footerSupportSetting = fn_get_setting('general.company.support_email');
                    $footerSupportEmail = is_string($footerSupportSetting) ? trim($footerSupportSetting) : '';
                    $footerSupportEmail = filter_var($footerSupportEmail, FILTER_VALIDATE_EMAIL) ? $footerSupportEmail : '';
                    $footerPhoneSetting = fn_get_setting('general.company.phone');
                    $footerPhone = is_string($footerPhoneSetting) ? trim($footerPhoneSetting) : '';
                    $footerPhoneDigits = preg_replace('/[^0-9]/', '', $footerPhone);
                    $footerPhoneHref = $footerPhoneDigits !== '' && preg_match('/^\+?[0-9 ().-]+$/D', $footerPhone)
                        ? 'tel:'.(str_starts_with($footerPhone, '+') ? '+' : '').$footerPhoneDigits
                        : null;
                @endphp
                <a href="{{ url('/') }}" class="inline-block">
                    <img @if($footerCompanyLogo) src="{{ $footerCompanyLogo }}" @else {!! \Modules\Website\Support\WebsiteImages::attributes('website/images/dawat-wordmark.png', '(min-width: 768px) 132px, 100px', 320) !!} @endif alt="{{ $footerCompanyName }}" class="block w-[100px] md:w-[132px] h-auto" loading="lazy" decoding="async">
                </a>

                @if($footerSocialLinks)
                    <nav aria-label="Social media" class="flex flex-wrap items-center gap-3 md:gap-4">
                        @foreach($footerSocialLinks as $socialLink)
                            <a href="{{ $socialLink['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $socialLink['type'] }} (opens in a new tab)" title="{{ $socialLink['type'] }}"
                               class="w-9 h-9 md:w-14 md:h-14 rounded-full border border-white/10 hover:border-white/40 flex items-center justify-center bg-white/[0.02] hover:bg-white/10 text-white transition-all">
                                @if(view()->exists('website::components.social-icon'))
                                    @include('website::components.social-icon', ['type' => $socialLink['type']])
                                @else
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M10 13a5 5 0 0 0 7 .5l3-3a5 5 0 0 0-7-7l-2 2M14 11a5 5 0 0 0-7-.5l-3 3a5 5 0 0 0 7 7l2-2"/></svg>
                                @endif
                            </a>
                        @endforeach
                    </nav>
                @endif

                @if($footerSupportEmail !== '' || $footerPhoneHref)
                    <address class="flex flex-col gap-3 not-italic text-sm text-white/80">
                        @if($footerSupportEmail !== '')
                            <a href="mailto:{{ $footerSupportEmail }}" class="break-all hover:text-white transition-colors"><span class="text-white/50">Support:</span> {{ $footerSupportEmail }}</a>
                        @endif
                        @if($footerPhoneHref)
                            <a href="{{ $footerPhoneHref }}" class="hover:text-white transition-colors"><span class="text-white/50">Phone:</span> {{ $footerPhone }}</a>
                        @endif
                    </address>
                @endif
            </div>

            {{-- Footer navigation: About and Policy; Help links are not available yet. --}}
            <div class="grid grid-cols-2 gap-x-8 gap-y-6 sm:gap-16 lg:gap-20 w-full lg:w-auto">

                {{-- Column 1: About --}}
                <div class="flex flex-col gap-3 md:gap-5">
                    <h5 class="font-outfit font-medium text-[12px] md:text-[16px] text-white">About</h5>
                    <ul class="flex flex-col gap-2.5 md:gap-3.5">
                        <li>
                            <a href="{{ route('website.about') }}" class="font-outfit text-[12px] md:text-[16px] text-white/80 hover:text-white transition-colors">
                                About Us
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('website.contact') }}" class="font-outfit text-[12px] md:text-[16px] text-white/80 hover:text-white transition-colors">
                                Contact Us
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('website.blogs') }}" class="font-outfit text-[12px] md:text-[16px] text-white/80 hover:text-white transition-colors">
                                Blogs
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('website.partner') }}" class="font-outfit text-[12px] md:text-[16px] text-white/80 hover:text-white transition-colors">
                                Partner
                            </a>
                        </li>
                    </ul>
                </div>

                {{-- Column 2: Help --}}
                {{--
                <div class="flex flex-col gap-3 md:gap-5">
                    <h5 class="font-outfit font-medium text-[12px] md:text-[16px] text-white">Help</h5>
                    <ul class="flex flex-col gap-2.5 md:gap-3.5">
                        <li>
                            <a href="#" class="font-outfit text-[12px] md:text-[16px] text-white/80 hover:text-white transition-colors">
                                Payments
                            </a>
                        </li>
                        <li>
                            <a href="#" class="font-outfit text-[12px] md:text-[16px] text-white/80 hover:text-white transition-colors">
                                Shipping
                            </a>
                        </li>
                        <li>
                            <a href="#" class="font-outfit text-[12px] md:text-[16px] text-white/80 hover:text-white transition-colors">
                                Cancellations &amp; Returns
                            </a>
                        </li>
                        <li>
                            <a href="#" class="font-outfit text-[12px] md:text-[16px] text-white/80 hover:text-white transition-colors">
                                FAQ
                            </a>
                        </li>
                    </ul>
                </div>
                --}}

                {{-- Column 3: Policy --}}
                <!-- <div class="flex flex-col gap-3 md:gap-5"> -->
                    <!-- <h5 class="font-outfit font-medium text-[12px] md:text-[16px] text-white">Policy</h5> -->
                    <!-- <ul class="flex flex-col gap-2.5 md:gap-3.5"> -->
                        <!-- <li>
                            <a href="{{ route('website.terms-and-conditions') }}" class="font-outfit text-[12px] md:text-[16px] text-white/80 hover:text-white transition-colors">
                                Terms of Use
                            </a>
                        </li> -->
                        {{-- <li>
                            <a href="#" class="font-outfit text-[12px] md:text-[16px] text-white/80 hover:text-white transition-colors">
                                Security
                            </a>
                        </li> --}}
                        <!-- <li>
                            <a href="{{ route('website.privacy-policy') }}" class="font-outfit text-[12px] md:text-[16px] text-white/80 hover:text-white transition-colors">
                                Privacy
                            </a>
                        </li> -->
                        {{-- <li>
                            <a href="#" class="font-outfit text-[12px] md:text-[16px] text-white/80 hover:text-white transition-colors">
                                Sitemap
                            </a>
                        </li> --}}
                    <!-- </ul> -->
                <!-- </div> -->

            </div>
        </div>

        {{-- Divider Line (Shape: 1240px, border: 1px solid rgba(255, 255, 255, 0.1)) --}}
        <div class="w-full border-t border-white/10 my-8"></div>

        {{-- Bottom Copyright Bar (Frame 2147228313) --}}
        <div class="flex flex-col sm:flex-row items-center justify-between gap-4 text-white/80 text-[12px] md:text-[16px]">
            <p>©2026 Curated By Dawat Eats</p>
            <div class="flex items-center gap-6">
                <a href="{{ route('website.terms-and-conditions') }}" class="hover:text-white transition-colors">Terms &amp; Conditions</a>
                <a href="{{ route('website.privacy-policy') }}" class="hover:text-white transition-colors">Privacy Policy</a>
            </div>
        </div>

    </div>
</footer>
