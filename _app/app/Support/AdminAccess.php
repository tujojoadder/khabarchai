<?php

namespace App\Support;

use App\Models\Admin;

class AdminAccess
{
    public const GROUPS = [
        'dashboard' => ['label' => 'ড্যাশবোর্ড', 'permissions' => ['dashboard.view' => 'সব সারাংশ ও আর্থিক dashboard দেখা']],
        'restaurants' => ['label' => 'রেস্টুরেন্ট', 'permissions' => ['restaurants.view' => 'তালিকা ও সাধারণ তথ্য দেখা', 'restaurants.create' => 'নতুন রেস্টুরেন্ট যোগ করা', 'restaurants.approve' => 'অনুমোদন / আবেদন বাতিল', 'restaurants.block' => 'ব্লক / আনব্লক', 'restaurants.delete' => 'রেস্টুরেন্ট সরানো', 'restaurants.finance' => 'বিক্রি, payout account ও সাম্প্রতিক অর্ডার দেখা']],
        'support' => ['label' => 'সাপোর্ট', 'permissions' => ['support.view' => 'টিকিট, কথোপকথন ও attachment দেখা', 'support.reply' => 'উত্তর দেওয়া ও অবস্থা পরিবর্তন']],
        'customers' => ['label' => 'কাস্টমার', 'permissions' => ['customers.view' => 'তালিকা ও বিস্তারিত দেখা', 'customers.block' => 'ব্লক / আনব্লক', 'customers.delete' => 'কাস্টমার সরানো']],
        'food-listings' => ['label' => 'ফুড লিস্টিং', 'permissions' => ['food-listings.view' => 'খাবারের তালিকা ও বিস্তারিত দেখা', 'food-listings.delete' => 'লিস্টিং সরানো']],
        'orders' => ['label' => 'অর্ডার', 'permissions' => ['orders.view' => 'অর্ডার ও invoice দেখা', 'orders.refund' => 'টাকা ফেরতের reference রেকর্ড']],
        'payouts' => ['label' => 'পেআউট', 'permissions' => ['payouts.view' => 'পেআউটের হিসাব ও account দেখা', 'payouts.generate' => 'বন্ধ সপ্তাহের payout তৈরি', 'payouts.pay' => 'টাকা পাঠানোর reference রেকর্ড']],
        'reports' => ['label' => 'রিপোর্ট', 'permissions' => ['reports.view' => 'আর্থিক রিপোর্ট ও CSV দেখা']],
        'settings' => ['label' => 'পেমেন্ট সেটিংস', 'permissions' => ['settings.view' => 'অগ্রিম ও commission settings দেখা', 'settings.update' => 'অগ্রিম / commission / minimum payout পরিবর্তন']],
    ];

    public const ROUTES = [
        'admin.dashboard' => 'dashboard.view',
        'admin.restaurants' => 'restaurants.view', 'admin.restaurants.show' => 'restaurants.view',
        'admin.restaurants.create' => 'restaurants.create', 'admin.restaurants.store' => 'restaurants.create',
        'admin.restaurants.approve' => 'restaurants.approve', 'admin.restaurants.reject' => 'restaurants.approve',
        'admin.restaurants.toggle-block' => 'restaurants.block', 'admin.restaurants.destroy' => 'restaurants.delete',
        'admin.locations.districts' => 'restaurants.create', 'admin.locations.upazilas' => 'restaurants.create',
        'admin.support' => 'support.view', 'admin.support.show' => 'support.view', 'admin.support.update' => 'support.reply',
        'admin.customers' => 'customers.view', 'admin.customers.show' => 'customers.view', 'admin.customers.toggle-block' => 'customers.block', 'admin.customers.destroy' => 'customers.delete',
        'admin.food-listings' => 'food-listings.view', 'admin.food-listings.show' => 'food-listings.view', 'admin.food-listings.destroy' => 'food-listings.delete',
        'admin.orders' => 'orders.view', 'admin.orders.show' => 'orders.view', 'admin.orders.invoice' => 'orders.view', 'admin.orders.refund' => 'orders.refund', 'admin.orders.refund.undo' => 'orders.refund',
        'admin.payouts' => 'payouts.view', 'admin.payouts.show' => 'payouts.view', 'admin.payouts.generate' => 'payouts.generate', 'admin.payouts.paid' => 'payouts.pay', 'admin.payouts.unpaid' => 'payouts.pay',
        'admin.reports' => 'reports.view', 'admin.settings' => 'settings.view', 'admin.settings.update' => 'settings.update',
    ];

    public static function keys(): array
    {
        return array_merge(...array_values(array_map(fn ($group) => array_keys($group['permissions']), self::GROUPS)));
    }

    public static function normalize(array $permissions): array
    {
        $out = array_values(array_intersect(self::keys(), $permissions));
        foreach ($out as $permission) {
            $module = explode('.', $permission)[0];
            if (in_array($module.'.view', self::keys(), true)) {
                $out[] = $module.'.view';
            }
        }
        $out = array_values(array_unique($out));
        sort($out);

        return $out;
    }

    public static function allowsRoute(?Admin $admin, ?string $route): bool
    {
        if (! $admin || ! $admin->is_active) {
            return false;
        }
        if ($admin->is_super_admin) {
            return true;
        }
        if (in_array($route, ['admin.workspace', 'admin.profile', 'admin.profile.update', 'admin.logout', 'admin.search'], true)) {
            return true;
        }

        return isset(self::ROUTES[$route]) && $admin->canAccess(self::ROUTES[$route]);
    }

    public static function homeRoute(Admin $admin): string
    {
        return $admin->is_super_admin ? 'admin.dashboard' : 'admin.workspace';
    }
}
