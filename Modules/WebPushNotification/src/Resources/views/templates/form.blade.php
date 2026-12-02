@extends('backend::layouts.app')

@section('title', isset($template) ? 'Edit Push Notification Template' : 'Create Push Notification Template')

@section('breadcrumbs')
@php
  $title = isset($template) ? 'Edit Push Notification Template' : 'Create Push Notification Template';
  $breadcrumbs = [
    ['label' => 'Dashboard', 'url' => route('dashboard.index')],
    ['label' => 'System Settings', 'url' => route('settings.index') ],
    ['label' => 'Push Notifications Templates', 'url' => route('push-notification-template.index') ],
    ['label' => $title, 'url' => null ],
  ];
@endphp

<x-breadcrumbs :breadcrumbs="$breadcrumbs" :name="$title" />
@endsection

@section('content')
@php
    $pushPreviewAppName = (string) config('app.name', 'Dawat');
    $pushPreviewAmount = fn_format_currency_amount(36.75, fn_get_setting('general.currency', 'USD'));
@endphp
<div class="push-template-page">
<div class="push-template-heading">
    <div>
        <p class="push-template-eyebrow">Messaging</p>
        <h1>{{ isset($template) ? 'Edit push notification template' : 'Create push notification template' }}</h1>
        <p>Set the title, message, and variables used in push notifications.</p>
    </div>
    <a href="{{ route('push-notification-template.index') }}" class="push-template-back">← Push templates</a>
</div>

<form id="templateForm" class="form-ajax push-template-form" method="POST"
    action="@isset($template) {{ route('push-notification-template.update', $template->id) }} @else {{ route('push-notification-template.store') }} @endisset">
    @csrf
    @isset($template) @method('PUT') @endisset

    <div class="push-template-fields">
    <div class="push-template-field">
        <label class="custom-label" for="name">Template name</label>
        <input type="text" name="name" id="name" maxlength="150" required value="{{ old('name', $template->name ?? '') }}" class="input-field" placeholder="For example: Order update">
        <p class="push-template-help">A recognizable name for admins. It is not shown to recipients.</p>
    </div>

    <div class="push-template-field">
        <label class="custom-label" for="subject">Notification title</label>
        <input type="text" name="subject" id="subject" maxlength="255" required value="{{ old('subject', $template->subject ?? '') }}" class="input-field" placeholder="Title shown in the notification">
        <p class="push-template-help push-help-row"><span>Keep the title short so it reads well on mobile devices.</span><span id="push-title-count"></span></p>
    </div>

    <div class="push-template-field push-template-field-wide">
        <label class="custom-label" for="body">Notification message</label>
        <textarea name="body" id="body" editor="false" data-height="400" class="input-field" rows="5" placeholder="Write the message shown to recipients">{{ old('body', $template->body ?? '') }}</textarea>
        <p class="push-template-help push-help-row"><span>Keep the message clear and use supported variables.</span><span id="push-body-count"></span></p>
    </div>

    <div class="push-template-field">
        <details class="push-template-definitions">
            <summary>Variable definitions <span>JSON</span></summary>
            <label class="custom-label" for="variables">Names and descriptions</label>
            <textarea name="variables" id="variables" class="input-field push-template-json" rows="6" spellcheck="false" placeholder='{"order_number": "Order number"}'>{{ old('variables', isset($template) && $template->variables !== null ? json_encode($template->variables, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : '') }}</textarea>
            <p class="push-template-help">These descriptions document supported variables. Actual values come from the notification event.</p>
        </details>
    </div>

    <div class="push-template-field">
        <label class="custom-label" for="is_active">Status</label>
        <select name="is_active" id="is_active" class="input-field">
            <option value="1" @selected(old('is_active', $template->is_active ?? true) == true)>Active</option>
            <option value="0" @selected(old('is_active', $template->is_active ?? true) == false)>Inactive</option>
        </select>
        <p class="push-template-help">Inactive templates are not sent to users.</p>
    </div>
    </div>

    <div class="push-template-preview" aria-label="Notification preview">
        <div>
            <div class="push-help-row"><p class="push-template-eyebrow">Notification preview</p><span id="push-preview-status" class="push-preview-status"></span></div>
            <div class="push-notification-card">
                <div class="push-notification-brand"><span class="push-notification-icon">{{ mb_substr($pushPreviewAppName, 0, 1) }}</span><span>{{ $pushPreviewAppName }}</span><span class="push-notification-time">now</span></div>
                <strong id="push-preview-title"></strong>
                <p id="push-preview-body"></p>
            </div>
            <label class="push-sample-toggle"><input type="checkbox" id="push-use-samples" checked> Show sample values</label>
            <p class="push-template-help">Illustrative preview. Appearance on the recipient’s device depends on their notification settings.</p>
        </div>
        <div>
            <p class="push-template-eyebrow">Available variables</p>
            <input type="search" id="push-variable-search" class="input-field push-variable-search" placeholder="Search variables" aria-label="Search available variables">
            <p class="push-template-help">Select a variable to insert it into the title or message.</p>
            <div id="push-variable-list"></div>
            <p id="push-variable-error" role="status" class="push-template-help"></p>
        </div>
    </div>

    <div class="push-template-actions">
        <x-button type="submit"  class="btn-primary"  label="Save" icon='' name='button' />
    </div>
</form>
</div>
@endsection

@section('styles')
<style>
    .push-template-page { --push-ink: #141414; --push-muted: #667987; --push-border: #dce5ea; }
    .push-template-heading { display: flex; align-items: center; justify-content: space-between; gap: 22px; margin-bottom: 20px; }
    .push-template-heading h1 { margin: 2px 0 6px; color: var(--push-ink); font-size: 25px; font-weight: 700; }
    .push-template-heading p { margin: 0; color: var(--push-muted); font-size: 13px; }
    .push-template-heading .push-template-eyebrow { color: #C2470A; font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
    .push-template-back { flex-shrink: 0; padding: 10px 14px; border: 1px solid var(--push-border); border-radius: 9px; color: var(--push-ink); font-size: 13px; font-weight: 600; text-decoration: none; }
    .push-template-back:hover { background: #f5f9fa; border-color: #b7cbd3; }
    .push-template-form { padding: 24px; border: 1px solid var(--push-border); border-radius: 14px; background: #fff; box-shadow: 0 4px 16px rgba(16, 54, 71, .06); }
    .push-template-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; }
    .push-template-field { min-width: 0; }
    .push-template-field-wide { grid-column: 1 / -1; }
    .push-template-field .custom-label { display: block; margin: 0 0 7px; color: #1F1F1F; font-size: 13px; font-weight: 700; }
    .push-template-field .input-field { width: 100%; min-height: 42px; border: 1px solid #cbd7de; border-radius: 8px; background-color: #fff; color: var(--push-ink); box-shadow: 0 1px 2px rgba(16, 54, 71, .03); }
    .push-template-field .input-field:focus { border-color: #FF6210; outline: 3px solid rgba(255, 98, 16, .12); }
    .push-template-field textarea.input-field { min-height: 132px; padding: 12px; line-height: 1.55; resize: vertical; }
    .push-template-field .push-template-json { min-height: 174px; background: #f8fafb; font: 13px/1.6 ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; }
    .push-template-help { margin: 6px 0 0; color: var(--push-muted); font-size: 11px; line-height: 1.5; }
    .push-help-row { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; }
    #push-title-count, #push-body-count { white-space: nowrap; }
    .push-template-definitions { border: 1px solid var(--push-border); border-radius: 8px; padding: 13px; }
    .push-template-definitions summary { cursor: pointer; font-size: 13px; font-weight: 600; color: var(--push-ink); }
    .push-template-definitions summary span { float: right; color: var(--push-muted); font: 11px monospace; }
    .push-template-definitions[open] .custom-label { margin-top: 16px; }
    .push-template-preview { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; margin-top: 24px; padding: 18px; border: 1px solid var(--push-border); border-radius: 10px; background: #f8fafb; }
    .push-template-preview .push-template-eyebrow { margin: 0 0 10px; color: #C2470A; font-size: 11px; font-weight: 700; text-transform: uppercase; }
    #push-preview-title, #push-preview-body { overflow-wrap: anywhere; white-space: pre-wrap; }
    #push-preview-body { margin: 8px 0; font-size: 13px; }
    .push-notification-card { padding: 18px; margin: 4px 0 14px; border: 1px solid #e1e6eb; border-radius: 14px; background: #fff; box-shadow: 0 5px 16px rgba(16, 54, 71, .06); }
    .push-notification-brand { display: flex; align-items: center; gap: 8px; margin-bottom: 14px; font-size: 12px; color: #667987; }
    .push-notification-icon { display: grid; place-items: center; width: 26px; height: 26px; border-radius: 7px; background: #ff6210; color: white; font-weight: 700; }
    .push-notification-time { margin-left: auto; font-size: 11px; }
    .push-preview-status { padding: 3px 8px; border-radius: 20px; background: #e9f8f0; color: #147d50; font-size: 10px; font-weight: 600; }
    .push-preview-status[data-active="false"] { background: #eef1f3; color: #667987; }
    .push-sample-toggle { display: flex; align-items: center; gap: 7px; font-size: 12px; color: var(--push-ink); }
    .push-sample-toggle input { accent-color: #ff6210; }
    .push-variable-search { width: 100%; border: 1px solid #cbd7de; border-radius: 7px; padding: 9px 10px; background: white; font-size: 12px; }
    #push-variable-list { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; max-height: 210px; overflow-y: auto; }
    #push-variable-list button { border: 1px solid #f5c9a5; border-radius: 6px; padding: 5px 8px; background: #fff0e2; color: #8d3508; font: 12px ui-monospace, monospace; cursor: pointer; }
    .push-template-actions { display: flex; justify-content: flex-end; margin-top: 24px; padding-top: 18px; border-top: 1px solid #e8eef1; }
    .push-template-actions .btn-primary { min-width: 112px; min-height: 42px; border-radius: 8px; font-weight: 650; }
    @media (max-width: 700px) {
        .push-template-heading { align-items: stretch; flex-direction: column; }
        .push-template-back { align-self: flex-start; }
        .push-template-form { padding: 16px; }
        .push-template-fields, .push-template-preview { grid-template-columns: 1fr; gap: 16px; }
        .push-template-field-wide { grid-column: auto; }
        .push-template-actions .btn-primary { width: 100%; }
    }
</style>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const title = document.getElementById('subject');
    const body = document.getElementById('body');
    const variables = document.getElementById('variables');
    const search = document.getElementById('push-variable-search');
    const samples = document.getElementById('push-use-samples');
    const status = document.getElementById('is_active');
    let insertTarget = body;
    [title, body].forEach(input => input.addEventListener('focus', () => { insertTarget = input; }));
    const sampleAmount = @json($pushPreviewAmount);
    const examples = {
        app_name: @json($pushPreviewAppName),
        customer_name: 'Aarav', restaurant_name: 'Rural Palms', restaurant_city: 'Mumbai',
        order_number: 'ORD-1001', order_total: sampleAmount, payment_amount: sampleAmount,
        refund_amount: sampleAmount, new_status: 'Preparing', estimated_delivery: '6:30 PM',
        cancellation_reason: 'Requested by the customer', reset_time: '26 Nov 2026, 10:00 AM',
        certificate_name: 'Halal certificate', admin_notes: 'Please upload a clear, current certificate',
        restaurant_status: 'Active', rejection_reason: 'Please provide the updated document',
        reviewed_at: '26 Nov 2026', updated_at: '26 Nov 2026', tax_type: 'GST',
        document_name: 'Business registration', step_name: 'Business details',
        reason: 'Please upload a legible document', refund_status: 'Processing',
        status_message: 'Your request is being reviewed', kyc_type_name: 'Business verification',
    };
    const refresh = () => {
        const preview = value => samples.checked ? value.replace(/\{\{\s*([A-Za-z_][A-Za-z0-9_.]*)\s*\}\}/g, (token, name) => examples[name] ?? token) : value;
        document.getElementById('push-preview-title').textContent = preview(title.value) || 'Notification title';
        document.getElementById('push-preview-body').textContent = preview(body.value) || 'Your notification message appears here.';
        document.getElementById('push-title-count').textContent = title.value.length + ' / 255';
        document.getElementById('push-body-count').textContent = body.value.length + ' characters';
        const badge = document.getElementById('push-preview-status');
        badge.textContent = status.value === '1' ? 'Active' : 'Inactive';
        badge.dataset.active = String(status.value === '1');
        const list = document.getElementById('push-variable-list');
        const error = document.getElementById('push-variable-error');
        list.replaceChildren();
        error.textContent = '';
        try {
            const data = JSON.parse(variables.value || '{}');
            if (!data || typeof data !== 'object') throw new Error();
            const entries = Array.isArray(data) ? data.map(item => typeof item === 'string' ? [item, item] : [item.name, item.description]) : Object.entries(data);
            let shown = 0;
            for (const [name, description] of entries) {
                if (!/^[A-Za-z_][A-Za-z0-9_.]*$/.test(name)) throw new Error();
                if (!(name + ' ' + description).toLowerCase().includes(search.value.toLowerCase())) continue;
                shown++;
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = '{' + '{' + name + '}' + '}';
                button.title = String(description || name);
                button.addEventListener('click', () => {
                    insertTarget.setRangeText(button.textContent, insertTarget.selectionStart, insertTarget.selectionEnd, 'end');
                    insertTarget.focus();
                    refresh();
                });
                list.appendChild(button);
            }
            if (!entries.length) error.textContent = 'No variables configured.';
            else if (!shown) error.textContent = 'No variables match your search.';
        } catch (_) {
            list.replaceChildren();
            error.textContent = 'Enter a valid JSON object of variable names and descriptions.';
        }
    };
    [title, body, variables, search].forEach(input => input.addEventListener('input', refresh));
    [samples, status].forEach(input => input.addEventListener('change', refresh));
    refresh();
});
</script>
@endsection
