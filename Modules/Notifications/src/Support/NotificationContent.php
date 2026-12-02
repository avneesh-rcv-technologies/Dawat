<?php

namespace Modules\Notifications\Support;

use Modules\Notifications\Models\Notification;

class NotificationContent
{
    public static function forDisplay(Notification $notification): array
    {
        $raw = $notification->data;
        $data = is_string($raw) ? json_decode($raw, true) : $raw;
        $data = is_array($data) ? $data : [];
        $title = $data['title'] ?? null;
        if (!is_string($title) || $title === '' || $title === 'Notification') {
            $title = preg_replace('/Notification$/', '', class_basename($notification->type));
            $title = preg_replace('/([a-z])([A-Z])/', '$1 $2', $title);
            $title = ucwords(str_replace('_', ' ', $title)) ?: 'Notification';
        }
        $body = $data['body'] ?? $data['message'] ?? $data['content'] ?? (is_string($raw) ? $raw : '');
        $body = is_string($body) ? $body : '';
        // Email head metadata and styles are not useful in a compact inbox preview.
        $preview = preg_replace('/<(head|style|script)\b[^>]*>.*?<\/\1>/is', '', $body);
        $preview = preg_replace('/<[^>]+>/', ' ', $preview);
        $preview = html_entity_decode($preview, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $preview = trim(preg_replace('/\s+/u', ' ', str_replace("\xc2\xa0", ' ', $preview)));

        return [
            'title' => $title, 'body' => $body, 'preview' => $preview,
            'isHtml' => preg_match('/<[a-z][^>]*>/i', $body) === 1,
            'contactQueryId' => $notification->type === 'contact_query_submitted' ? ($data['contact_query_id'] ?? null) : null,
        ];
    }
}
