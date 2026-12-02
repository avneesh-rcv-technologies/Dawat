@php
    // Acceptable $breadcrumbs format: [ ['label' => 'Home', 'url' => '/'], ['label' => 'Section', 'url' => '/section'], ['label' => 'Page'] ]
    $hasBreadcrumbs = !empty($breadcrumbs) && is_array($breadcrumbs);
    $lastCrumb = null;
    if ($hasBreadcrumbs) {
        $lastCrumb = end($breadcrumbs);
    }

    // Match the page's horizontal layout rather than giving every title a fixed inset.
    $contentClasses = preg_split('/\s+/', trim($__env->yieldContent('content-class', 'space-y-6 px-6 md:px-28 py-6')));
    $headingClasses = implode(' ', array_filter($contentClasses, function ($class) {
        return preg_match('/^(?:(?:sm|md|lg|xl|2xl):)*(?:p(?:x|l|r|s|e)?-|max-w-|w-|mx-|container$)/', $class)
            || preg_match('/^[a-z][a-z0-9-]*-content$/', $class);
    }));
@endphp

@if($hasBreadcrumbs)
    <nav aria-label="Breadcrumb" class="gl-breadcrumbs border-b border-[#EEE9E4] bg-white px-1">
        <ol class="breadcrumb-list breadcrumb flex items-center gap-1 text-sm">
            @foreach($breadcrumbs as $index => $crumb)
                <li class="gl-breadcrumb-item gl-breadcrumb-item-sm">
                    @php $isLast = $index === array_key_last($breadcrumbs); @endphp
                    @if(!$isLast && !empty($crumb['url']))
                        <a href="{{ $crumb['url'] }}" class="text-gray-500 transition-colors hover:text-[#FF6210]">{{ $crumb['label'] }}</a>
                    @else
                        <span class="text-[#111111] font-semibold">{{ $crumb['label'] }}</span>
                    @endif
                </li>                
            @endforeach
        </ol>
    </nav>

    <div class="backend-page-heading min-w-0 {{ $headingClasses }}" style="padding-top: 0.75rem; padding-bottom: 1rem;">
        <h1 class="text-2xl font-bold text-[#111111] break-words">{{ $name ?? ($lastCrumb['label'] ?? '') }}</h1>
    </div>

@else
    <div class="backend-page-heading flex items-center gap-3 min-w-0 {{ $headingClasses }}" style="padding-top: 0.75rem; padding-bottom: 1rem;">
        @if(!empty($route))
            <a href="{{$route}}" class="mr-4 text-gray-600 transition-colors hover:text-[#FF6210]">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
            </a>
        @endif
        <h1 class="text-2xl font-bold text-gray-800 break-words">{{$name}}</h1>
    </div>
@endif
