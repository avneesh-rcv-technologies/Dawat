<?php

namespace Modules\MobileConfiguration\Listeners;

use Modules\Core\Events\RegisterSettingsMenu;

class RegisterMobileSettings
{
    public function handle(RegisterSettingsMenu $event): void
    {
        $event->register([
            'category_code' => "general",
            'title' => 'Mobile CMS',
            'description' => 'Manage content pages displayed in the mobile app.',
            'route' => route('mobileconfiguration.cms.index'),
            'icon' => 'article',
            'guard' => 'admin',
            'permission' => 'mobileconfiguration.cms.index'
        ]);
    }
}
