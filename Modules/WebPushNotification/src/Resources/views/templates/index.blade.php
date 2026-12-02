@extends('backend::layouts.app')

@section('title', 'Push Notifications Templates')

@section('breadcrumbs')
    @php
        $breadcrumbs = [
            ['label' => 'Dashboard', 'url' => route('dashboard.index')],
            ['label' => 'System Settings', 'url' => route('settings.index')],
            ['label' => 'Push Notifications Templates'],
        ];
    @endphp
    <x-breadcrumbs :breadcrumbs="$breadcrumbs" name="" />
@endsection

@section('content')
    <div class="push-template-list-heading">
        <p>Messaging</p>
        <h1>Push notification templates</h1>
        <span>Manage notification titles, messages, variables, and active status for current app events.</span>
    </div>
    <div class="push-template-summary">
        <div><span class="push-summary-icon">◫</span><p>All templates<strong>{{ number_format($summary->total) }}</strong></p></div>
        <div><span class="push-summary-icon push-summary-active">✓</span><p>Active<strong>{{ number_format($summary->active) }}</strong></p></div>
        <div><span class="push-summary-icon push-summary-inactive">Ⅱ</span><p>Inactive<strong>{{ number_format($summary->inactive) }}</strong></p></div>
    </div>
    <x-data-view :data="$lists" title="" url="" />   
@endsection

@section('styles')
<style>
    .push-template-list-heading { margin-bottom: 20px; }
    .push-template-list-heading p { margin: 0 0 4px; color: #C2470A; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; }
    .push-template-list-heading h1 { margin: 0 0 6px; color: #141414; font-size: 25px; font-weight: 700; }
    .push-template-list-heading span { color: #667987; font-size: 13px; }
    .push-template-summary { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; margin-bottom: 24px; }
    .push-template-summary > div { display: flex; align-items: center; gap: 14px; padding: 20px; border: 1px solid #e5e9ed; border-radius: 12px; background: white; box-shadow: 0 2px 4px rgba(16, 54, 71, .03); }
    .push-template-summary p { margin: 0; color: #667987; font-size: 12px; }
    .push-template-summary strong { display: block; margin-top: 6px; color: #141414; font-size: 26px; }
    .push-summary-icon { display: grid; place-items: center; width: 42px; height: 42px; border-radius: 10px; background: #fff0e2; color: #c2470a; font-size: 21px; }
    .push-summary-active { color: #147d50; background: #e9f8f0; }
    .push-summary-inactive { color: #667987; background: #f0f3f5; }
    @media (max-width: 600px) { .push-template-summary { gap: 8px; } .push-template-summary > div { flex-direction: column; align-items: flex-start; padding: 12px; } }
</style>
@endsection

