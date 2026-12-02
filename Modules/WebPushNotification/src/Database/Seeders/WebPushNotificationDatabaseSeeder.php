<?php

namespace Modules\WebPushNotification\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Notifications\Models\NotificationChannel;
use Modules\Notifications\Models\NotificationEvent;
use Modules\Notifications\Models\NotificationMapping;
use Modules\WebPushNotification\Channels\WebPushChannel;
use Modules\WebPushNotification\Models\NotificationTemplate;
use Modules\WebPushNotification\Support\WebPushTemplateCatalog;

class WebPushNotificationDatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        DB::transaction(function () {
            $channel = NotificationChannel::firstOrCreate(['name' => 'webpush'], [
                'channel_class' => WebPushChannel::class, 'status' => true, 'config' => [],
            ]);
            foreach (WebPushTemplateCatalog::definitions() as $definition) {
                $event = NotificationEvent::firstOrCreate(['event_code' => $definition['event']], [
                    'event_name' => Str::headline($definition['event']),
                    'event_description' => $definition['subject'],
                    'notification_class' => $definition['notification_class'],
                ]);
                $template = WebPushTemplateCatalog::seed($definition['event']);
                NotificationMapping::firstOrCreate(['event_id' => $event->id, 'channel_id' => $channel->id], [
                    'template_id' => (string) $template->id, 'recipients' => $definition['recipients'],
                ]);
            }
            NotificationTemplate::firstOrCreate(['name' => 'Default Notification'], [
                'subject' => 'New Notification', 'body' => 'You have a new notification: {{message}}',
                'variables' => ['message' => 'The notification message'], 'is_active' => true,
            ]);
            NotificationTemplate::firstOrCreate(['name' => 'Account Update'], [
                'subject' => 'Account Update', 'body' => 'Your account has been updated. If this was not you, please contact support.',
                'variables' => [], 'is_active' => true,
            ]);
        });
        $this->command?->info('Web-push templates refreshed. Existing recipients, mappings and enabled states preserved.');
    }
}
