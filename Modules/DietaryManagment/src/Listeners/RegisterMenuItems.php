<?php

namespace Modules\DietaryManagment\Listeners;

use Modules\Core\Events\RegisterMenu;

class RegisterMenuItems
{
    public function handle(RegisterMenu $event): void
    {
        $event->addItem([
            'label' => 'Dietary Manage',
            'icon' => 'eco',
            'guard' => 'admin',
            'permission' => [
                'admin.dietarymanagment.labels.index',
                'admin.dietarymanagment.certifications.index',
            ],
            'position' => 60,
            'children' => [
                [
                    'label' => 'Labels',
                    'position' => 10,
                    'icon' => 'label',
                    'route' => 'admin.dietarymanagment.labels.index',
                    'permission' => 'admin.dietarymanagment.labels.index',
                ],
                [
                    'label' => 'Certifications',
                    'position' => 20,
                    'icon' => 'verified',
                    'route' => 'admin.dietarymanagment.certifications.index',
                    'permission' => 'admin.dietarymanagment.certifications.index',
                ],
            ],
        ]);
    }
}
