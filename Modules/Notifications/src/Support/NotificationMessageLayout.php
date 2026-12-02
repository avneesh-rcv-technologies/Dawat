<?php

namespace Modules\Notifications\Support;

use Modules\EmailNotification\Support\DawatEmail;

class NotificationMessageLayout
{
    public static function render(string $title, string $body): string
    {
        return DawatEmail::render([
            'title' => e(strip_tags($title)),
            'badge' => 'NOTIFICATION',
            'headline' => e(strip_tags($title)),
            'intro' => [nl2br(e(html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5, 'UTF-8')))],
            'footer' => 'You received this notification about your activity on Dawat.',
            'year' => date('Y'),
        ]);
    }
}
