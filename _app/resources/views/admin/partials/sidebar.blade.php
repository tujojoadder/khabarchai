@php
    $menu = [
        ['route'=>'admin.workspace','icon'=>'fa-briefcase','label'=>'আমার কাজ'],
        ['route' => 'admin.dashboard', 'icon' => 'fa-gauge-high', 'label' => 'ড্যাশবোর্ড'],
        ['route' => 'admin.restaurants', 'icon' => 'fa-store', 'label' => 'রেস্টুরেন্ট ম্যানেজমেন্ট'],
        ['route' => 'admin.customers', 'icon' => 'fa-users', 'label' => 'কাস্টমার ম্যানেজমেন্ট'],
        ['route' => 'admin.food-listings', 'icon' => 'fa-bowl-food', 'label' => 'ফুড লিস্টিং'],
        ['route' => 'admin.orders', 'icon' => 'fa-receipt', 'label' => 'অর্ডার'],
        ['route' => 'admin.payouts', 'icon' => 'fa-money-bill-transfer', 'label' => 'রেস্টুরেন্ট পেআউট'],
        ['route' => 'admin.reports', 'icon' => 'fa-chart-line', 'label' => 'রিপোর্ট'],
        ['route'=>'admin.support','icon'=>'fa-headset','label'=>'সাপোর্ট'],
        ['route'=>'admin.staff.index','icon'=>'fa-user-shield','label'=>'স্টাফ ও অনুমতি'],
        ['route' => 'admin.settings', 'icon' => 'fa-gear', 'label' => 'বেসিক সেটিংস'],
    ];
@endphp

<aside class="sidebar" id="admin-sidebar">
    <div class="sidebar-brand">
        <div class="brand-mark"><img src="{{ asset('assets/images/app-icon-v2-192.png') }}" width="36" height="36" alt="KhabarChai"></div>
        <div class="brand-text">KhabarChai অ্যাডমিন
            <small>KhabarChai</small>
        </div>
    </div>

    <nav class="sidebar-nav">
        @foreach ($menu as $item)
            @continue(!\App\Support\AdminAccess::allowsRoute(auth('admin')->user(), $item['route']))
            @continue($item['route'] === 'admin.workspace' && auth('admin')->user()->is_super_admin)
            <a href="{{ route($item['route']) }}" @class([
                'nav-link',
                'active' => request()->routeIs($item['route'] . '*'),
            ])>
                <i class="fa-solid {{ $item['icon'] }}"></i>
                <span class="link-text">{{ $item['label'] }}</span>
            </a>
        @endforeach

        <form method="POST" action="{{ route('admin.logout') }}" class="sidebar-logout-form"
            onsubmit="return confirm('আপনি কি লগ আউট করতে চান?');">
            @csrf
            <button type="submit" class="nav-link nav-link-logout">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span class="link-text">লগ আউট</span>
            </button>
        </form>
    </nav>

    <div class="sidebar-foot">
    </div>
</aside>

