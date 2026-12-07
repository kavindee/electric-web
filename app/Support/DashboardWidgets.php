<?php

namespace App\Support;

class DashboardWidgets
{
    public static function all(): array
    {
        return [
            'todays_sales' => [
                'label' => "Today's Sales",
                'permission' => null, // gated by canAny(['access pos', 'view sales']) in Dashboard.php
            ],
            'month_revenue' => [
                'label' => "This Month's Revenue",
                'permission' => 'view sales report',
            ],
            'low_stock_count' => [
                'label' => 'Low Stock Items (stat card)',
                'permission' => 'view low stock alerts',
            ],
            'pending_returns_count' => [
                'label' => 'Pending Returns (stat card)',
                'permission' => 'approve returns',
            ],
            'customer_dues_total' => [
                'label' => 'Customer Dues (stat card)',
                'permission' => 'view customers',
            ],
            'supplier_dues_total' => [
                'label' => 'Supplier Dues (stat card)',
                'permission' => 'view suppliers',
            ],
            'cash_in_drawer' => [
                'label' => 'Cash in Drawer (Today)',
                'permission' => 'perform day-end',
            ],
            'unsettled_card_koko' => [
                'label' => 'Unsettled Card/Koko',
                'permission' => 'settle accounts',
            ],
            'sales_trend' => [
                'label' => 'Sales Trend Chart (7 days)',
                'permission' => 'view sales report',
            ],
            'low_stock_items' => [
                'label' => 'Low Stock Items (table)',
                'permission' => 'view low stock alerts',
            ],
            'pending_returns_list' => [
                'label' => 'Pending Returns (table)',
                'permission' => 'approve returns',
            ],
            'recent_activity' => [
                'label' => 'Recent Activity Feed',
                'permission' => 'view audit trail',
            ],
        ];
    }
}