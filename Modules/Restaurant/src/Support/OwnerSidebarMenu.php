<?php

namespace Modules\Restaurant\Support;

class OwnerSidebarMenu
{
    public static function arrange(array $items, ?int $restaurantId): array
    {
        $positions = [
            'dashboard.index' => 10,
            'admin.restaurant.menu.mine' => 20,
            'admin.customer.index' => 30,
            'admin.kyc.submissions.index' => 40,
            'admin.restaurant.approvals.index' => 50,
            'admin.refunds.index' => 60,
            'admin.order-commissions.index' => 70,
            'settings.index' => 80,
        ];
        $menu = [];
        foreach ($items as $item) {
            if (isset($item['children'])) {
                $item['children'] = array_values(array_filter(
                    $item['children'],
                    fn ($child) => in_array($child['route'] ?? '', ['admin.orders.index', 'admin.transactions.index'], true)
                ));
                if ($item['children']) {
                    $item['position'] = 55;
                    $menu[] = $item;
                }
                continue;
            }
            $route = $item['route'] ?? '';
            if (!isset($positions[$route])) {
                continue;
            }
            $item['position'] = $positions[$route];
            if ($route === 'admin.order-commissions.index') {
                $item['route'] = 'admin.restaurant.payouts.index';
                $item['permission'] = 'admin.restaurant.payouts.index';
            }
            if ($route === 'admin.restaurant.menu.mine') {
                $item['label'] = 'Menu Management';
            }
            if ($route === 'admin.customer.index') {
                if (!$restaurantId) {
                    continue;
                }
                $item['route'] = 'admin.restaurant.customers.index';
                $item['permission'] = 'admin.restaurant.view';
            }
            $menu[] = $item;
        }
        usort($menu, fn ($a, $b) => $a['position'] <=> $b['position']);

        return $menu;
    }
}
