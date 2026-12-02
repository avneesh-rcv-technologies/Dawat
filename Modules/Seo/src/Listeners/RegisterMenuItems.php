<?php

namespace Modules\Seo\Listeners;

use Modules\Core\Events\RegisterMenu;

class RegisterMenuItems
{
    public function handle(RegisterMenu $event): void
    {
        $event->addItem([
            'label' => 'SEO',
            'icon' => 'web',
            'permission' => '',
            'position' => 100,
            'route' => '',
            'children' => [
                [
                    'label' => 'Analytics',
                    'position' => 10,
                    'permission' => 'admin.seo.analytics.index',
                    'route' => 'admin.seo.analytics.index',
                ],
                [
                    'label' => 'Configuration',
                    'position' => 20,
                    'permission' => 'admin.seo.settings.index',
                    'route' => 'admin.seo.settings.index',
                ],
                [
                    'label' => 'Pages',
                    'position' => 30,
                    'permission' => 'admin.seo.pages.index',
                    'route' => 'admin.seo.pages.index',
                ],
                [
                    'label' => 'Redirects',
                    'position' => 40,
                    'permission' => 'admin.seo.redirects.index',
                    'route' => 'admin.seo.redirects.index',
                ],
                [
                    'label' => 'Sitemap',
                    'position' => 50,
                    'permission' => 'admin.seo.sitemap.index',
                    'route' => 'admin.seo.sitemap.index',
                ],
                [
                    'label' => 'Robots.txt',
                    'position' => 60,
                    'permission' => 'admin.seo.robots.index',
                    'route' => 'admin.seo.robots.index',
                ],
            ],
        ]);
    }
}
