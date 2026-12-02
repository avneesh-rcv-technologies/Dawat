{{-- Version: 2.0 - Updated with proper tabs like restaurant view --}}
@extends('backend::layouts.app')

@section('title', 'Customer Details')

@section('breadcrumbs')
    @php
        $breadcrumbs = [
            ['label' => 'Dashboard', 'url' => route('dashboard.index')],
            ['label' => 'Customers', 'url' => $customersUrl],
            ['label' => 'Customer Details'],
        ];
    @endphp
    <x-breadcrumbs :breadcrumbs="$breadcrumbs" name="Customer Details" />
@endsection

@section('content')
    <div class="customer-detail-page mx-auto">
        @if($errors->any())
            <div class="mb-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>
        @endif
        <!-- Header -->
        <div class="customer-profile-header bg-white rounded-t-lg border-b border-gray-200 py-4 mb-6">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-4">
                    <a href="{{ $customersUrl }}" aria-label="Back to customers"
                        class="p-2 rounded-md hover:bg-gray-100 text-gray-600 hover:text-gray-900 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                    </a>
                    <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                        <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-xl font-semibold text-gray-900">{{ $customer->name }}</h2>
                        <p class="text-sm text-gray-500">{{ $isRestaurantOwner ? "Customer activity at your restaurant" : "Customer profile and order activity" }}</p>
                    </div>
                </div>
                <div class="flex items-center space-x-3">
                    @if(bouncer('admin')->hasPermission('admin.customer.edit'))
                        <x-modal
                            buttonText='<svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg> Edit Customer'
                            modalTitle="Edit Customer"
                            id="customer_view_edit_modal"
                            ajaxUrl="{{ route('admin.customer.edit', $customer->id) }}"
                            buttonClass="inline-flex items-center px-4 py-2 bg-[var(--color-black)] border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-purple-700"
                            modalSize="2xl" />
                    @endif
                </div>
            </div>
        </div>

        <!-- Analytics Summary Cards (Always Visible) -->
        @if(isset($analytics))
        <div class="mb-6">
            <div class="customer-analytics-toolbar flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900">Customer Analytics</h3>
                <form method="GET" class="customer-profile-filter flex items-center gap-2">
                    <input type="hidden" name="tab" value="{{ request('tab', 'details') }}" data-customer-tab-input>
                    <label class="flex items-center gap-2 text-sm text-gray-600">
                        <span>From</span>
                        <input type="date" name="date_from" value="{{ $dateFrom }}" class="px-3 py-2 border border-gray-300 rounded-lg text-sm text-gray-900 focus:ring-2 focus:ring-blue-500 bg-white">
                    </label>
                    <label class="flex items-center gap-2 text-sm text-gray-600">
                        <span>To</span>
                        <input type="date" name="date_to" value="{{ $dateTo }}" class="px-3 py-2 border border-gray-300 rounded-lg text-sm text-gray-900 focus:ring-2 focus:ring-blue-500 bg-white">
                    </label>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm hover:bg-blue-700 transition-colors flex items-center gap-1 shadow-sm">
                        <i class="fas fa-filter"></i> <span>Filter</span>
                    </button>
                </form>
            </div>

            <div class="customer-metrics grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-lg p-4 shadow-sm border border-gray-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Total Orders</p>
                            <p class="text-2xl font-bold text-gray-900 mt-1">{{ $analytics['orders']['total'] }}</p>
                            <p class="text-xs text-green-600 mt-1">{{ $analytics['orders']['completed'] }} completed</p>
                        </div>
                        <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center">
                            <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg p-4 shadow-sm border border-gray-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Total Spent</p>
                            <p class="text-2xl font-bold text-gray-900 mt-1">{{ $analytics['spending']['total_formatted'] ?? fn_convert_currency($analytics['spending']['total'] ?? 0, $analytics['spending']['currency'] ?? fn_get_setting('general.currency', 'USD')) }}</p>
                            <p class="text-xs text-gray-600 mt-1">Avg: {{ $analytics['spending']['average_order_value_formatted'] ?? fn_convert_currency($analytics['spending']['average_order_value'] ?? 0, $analytics['spending']['currency'] ?? fn_get_setting('general.currency', 'USD')) }}</p>
                        </div>
                        <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                            <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg p-4 shadow-sm border border-gray-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Pending Orders</p>
                            <p class="text-2xl font-bold text-gray-900 mt-1">{{ $analytics['orders']['pending'] }}</p>
                            <p class="text-xs text-yellow-600 mt-1">Active orders</p>
                        </div>
                        <div class="w-12 h-12 bg-yellow-100 rounded-full flex items-center justify-center">
                            <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg p-4 shadow-sm border border-gray-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Cancelled</p>
                            <p class="text-2xl font-bold text-gray-900 mt-1">{{ $analytics['orders']['cancelled'] }}</p>
                            <p class="text-xs text-red-600 mt-1">Cancelled orders</p>
                        </div>
                        <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center">
                            <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- Tabs -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-6">
            <div class="customer-profile-tabs flex border-b border-gray-200" role="tablist" aria-label="Customer details sections">
                <button type="button" class="tab-btn tab-active" data-tab="details">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Details
                </button>
                @if(isset($analytics))
                <button type="button" class="tab-btn" data-tab="orders">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                    </svg>
                    Orders
                </button>
                <button type="button" class="tab-btn" data-tab="restaurants">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4">
                        </path>
                    </svg>
                    Restaurants
                </button>
                <button type="button" class="tab-btn" data-tab="transactions">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z">
                        </path>
                    </svg>
                    Transactions
                </button>
                @endif
            </div>
        </div>

        <!-- Tab Contents -->
        <div class="tab-content" id="tab-details">
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                @include('acl::customer.partials.details', ['customer' => $customer])
            </div>
        </div>

        @if(isset($analytics))
        <div class="tab-content hidden" id="tab-orders">
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                @include('acl::customer.partials.orders', ['analytics' => $analytics, 'customer' => $customer])
            </div>
        </div>

        <div class="tab-content hidden" id="tab-restaurants">
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                @include('acl::customer.partials.restaurants', ['analytics' => $analytics])
            </div>
        </div>

        <div class="tab-content hidden" id="tab-transactions">
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                @include('acl::customer.partials.transactions', ['analytics' => $analytics])
            </div>
        </div>
        @endif
    </div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const page = document.querySelector('.customer-detail-page');
    if (!page) return;
    const buttons = Array.from(page.querySelectorAll('.customer-profile-tabs .tab-btn'));
    const panels = Array.from(page.querySelectorAll('.tab-content'));
    const tabInput = page.querySelector('[data-customer-tab-input]');
    function activate(tab, updateUrl = false, focus = false) {
        if (!buttons.some(button => button.dataset.tab === tab)) tab = 'details';
        panels.forEach(panel => {
            panel.classList.toggle('hidden', panel.id !== 'tab-' + tab);
            panel.setAttribute('role', 'tabpanel');
            panel.setAttribute('aria-labelledby', panel.id + '-button');
        });
        buttons.forEach(button => {
            const active = button.dataset.tab === tab;
            button.id = 'tab-' + button.dataset.tab + '-button';
            button.setAttribute('role', 'tab');
            button.setAttribute('aria-controls', 'tab-' + button.dataset.tab);
            button.setAttribute('aria-selected', String(active));
            button.tabIndex = active ? 0 : -1;
            button.classList.toggle('tab-active', active);
            if (active && focus) button.focus();
        });
        if (tabInput) tabInput.value = tab;
        if (updateUrl) {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', tab);
            window.history.replaceState(null, '', url);
        }
    }
    activate(new URL(window.location.href).searchParams.get('tab') || 'details');
    buttons.forEach((button, index) => {
        button.addEventListener('click', () => activate(button.dataset.tab, true));
        button.addEventListener('keydown', event => {
            const next = event.key === 'ArrowRight' ? (index + 1) % buttons.length
                : event.key === 'ArrowLeft' ? (index + buttons.length - 1) % buttons.length
                : event.key === 'Home' ? 0 : event.key === 'End' ? buttons.length - 1 : null;
            if (next === null) return;
            event.preventDefault();
            activate(buttons[next].dataset.tab, true, true);
        });
    });
});
</script>

<style>
    /* Tab Styles */
    .customer-detail-page .tab-btn {
        display: flex;
        align-items: center;
        padding: 1rem 1.5rem;
        font-weight: 500;
        color: #6b7280;
        border-bottom: 2px solid transparent;
        transition: all 0.2s ease-in-out;
        cursor: pointer;
        background: none;
        border: none;
        border-radius: 0;
    }

    .customer-detail-page .tab-btn:hover {
        color: #374151;
        background-color: #f9fafb;
    }

    .customer-detail-page .tab-btn.tab-active {
        color: #9333EA;
        border-bottom-color: #9333EA;
        background-color: #faf5ff;
    }

    .customer-detail-page .tab-content {
        animation: customerDetailFadeIn 0.3s ease-in-out;
    }

    @keyframes customerDetailFadeIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    .customer-detail-page { min-width:0;color:#253249; }
    .customer-detail-page .customer-profile-header { border:1px solid #e2e8ee;border-radius:14px;padding:22px 24px;box-shadow:0 1px 3px #18223505; }
    .customer-detail-page .customer-profile-header > div { gap:16px;flex-wrap:wrap; }
    .customer-detail-page .customer-profile-header h2 { overflow-wrap:anywhere;font-size:22px; }
    .customer-detail-page .customer-profile-header p { margin-top:4px;line-height:1.6; }
    .customer-detail-page .customer-analytics-toolbar { gap:16px;flex-wrap:wrap; }
    .customer-detail-page .customer-profile-filter { flex-wrap:wrap;gap:10px; }
    .customer-detail-page .customer-profile-filter input[type=date] { min-height:38px;max-width:160px; }
    .customer-detail-page .customer-metrics > div { border-radius:12px;box-shadow:0 1px 3px #18223505;padding:20px;min-width:0; }
    .customer-detail-page .customer-metrics .text-2xl { font-variant-numeric:tabular-nums;overflow-wrap:anywhere; }
    .customer-detail-page .customer-profile-tabs { overflow-x:auto; }
    .customer-detail-page .tab-btn { white-space:nowrap;flex:none;min-height:52px;border-bottom:2px solid transparent; }
    .customer-detail-page .tab-btn.tab-active { color:#c2470a;background:#fff5ec;border-bottom-color:#ff6210; }
    .customer-detail-page .tab-content > .bg-white { border-radius:14px;box-shadow:0 1px 3px #18223505; }
    .customer-detail-page .customer-info-card { border:1px solid #e4e9ef;border-radius:10px;background:#fafbfd;padding:22px;min-width:0; }
    .customer-detail-page .customer-info-card h3 { font-size:15px;font-weight:650;margin:0 0 18px; }
    .customer-detail-page .customer-info-card dl { margin:0; }
    .customer-detail-page .customer-info-card dl > div { display:grid;grid-template-columns:minmax(110px,1fr) minmax(0,1.5fr);gap:16px;padding:11px 0;border-bottom:1px solid #e9edf2;font-size:13px;line-height:1.7; }
    .customer-detail-page .customer-info-card dl > div:last-child { border-bottom:0; }
    .customer-detail-page .customer-info-card dt { color:#7b8798; }
    .customer-detail-page .customer-info-card dd { margin:0;text-align:right;overflow-wrap:anywhere; }
    .customer-detail-page .customer-info-card a { color:#b7440b;text-decoration:none; }
    .customer-detail-page .customer-info-card a:hover { text-decoration:underline; }
    .customer-detail-page :is(a,button,input):focus-visible { outline:2px solid #e45a0a;outline-offset:3px; }
    @media(max-width:640px) {
        .customer-detail-page .customer-profile-header { padding:18px; }
        .customer-detail-page .customer-profile-header .space-x-4 { gap:12px; }
        .customer-detail-page .customer-profile-header h2 { font-size:19px; }
        .customer-detail-page .customer-profile-filter { width:100%; }
        .customer-detail-page .customer-profile-filter label { flex:1 1 140px;flex-wrap:wrap; }
        .customer-detail-page .customer-profile-filter input[type=date] { width:100%;max-width:none; }
        .customer-detail-page .tab-btn { padding:12px 16px;font-size:13px; }
        .customer-detail-page .customer-info-card { padding:16px; }
        .customer-detail-page .customer-info-card dl > div { grid-template-columns:minmax(0,1fr);gap:3px; }
        .customer-detail-page .customer-info-card dd { text-align:left; }
    }
    @media(prefers-reduced-motion:reduce) { .customer-detail-page .tab-content { animation:none; } }
</style>
@endsection
