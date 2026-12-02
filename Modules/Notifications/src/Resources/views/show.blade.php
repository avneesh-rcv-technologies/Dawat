@extends('backend::layouts.app')

@section('title', 'Notification Details')

@section('content')
@php
    // Decode data if it's a string
    $notifData = is_string($notification->data) ? json_decode($notification->data, true) : $notification->data;
    if (!is_array($notifData)) {
        $notifData = [];
    }
    
    // Extract title and body
    $title = $notifData['title'] ?? 'Notification';
    $body = $notifData['body'] ?? $notifData['message'] ?? $notifData['content'] ?? '';
    
    // If still empty, try to extract from notification type
    if ($title === 'Notification') {
        $type = class_basename($notification->type);
        $title = preg_replace('/Notification$/', '', $type);
        $title = preg_replace('/([a-z])([A-Z])/', '$1 $2', $title);
    }
    
    // If body is still empty, use the data as string
    if (empty($body) && is_string($notification->data)) {
        $body = $notification->data;
    }

    $isHtml = preg_match('/<[a-z][^>]*>/i', $body) === 1;
@endphp

<div class="max-w-4xl mx-auto px-4 py-10">
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-bold mb-2">{{ $title }}</h2>
        <div class="text-gray-600 mb-4">{{ $notification->created_at->format('M d, Y g:i A') }}</div>
        @if ($isHtml)
            {{-- Keep email styles and markup isolated from the dashboard. Scripts and same-origin access stay disabled. --}}
            <iframe
                title="Notification content"
                srcdoc="{{ $body }}"
                sandbox="allow-popups allow-popups-to-escape-sandbox"
                referrerpolicy="no-referrer"
                class="w-full rounded-lg border-0 mb-6"
                style="height: 70vh; min-height: 400px;"
            ></iframe>
        @else
            <div class="text-gray-800 mb-6 whitespace-pre-wrap break-words">{{ $body }}</div>
        @endif
        <a href="{{ route('system.notifications') }}" class="btn btn-secondary">Back</a>
    </div>
</div>
@endsection
