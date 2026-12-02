<?php

namespace Modules\GeneralSetting\Listeners;

use Modules\Core\Events\RegisterSettingsMenu;

class Settings
{
    public function handle(RegisterSettingsMenu $event): void
    {
        $event->register(
            [
                'category_code' => "general",
                'title' => 'General Information',
                'description' => 'Configure store name, contact information, and basic preferences.',
                'route' => route('settings.configuration'),
                'icon' => 'settings',
                'permission' => 'settings.configuration'
            ]
        );

        $event->register(
            [
                'category_code' => 'general',
                'title' => 'Gallery',
                'description' => 'Manage gallery images displayed on the app home screen.',
                'route' => route('gallery.index'),
                'icon' => 'collections',
                'permission' => 'gallery.index'
            ]
        );
    }
}
