@php
    $bottomAdmin = auth('admin')->user();
    $bottomHome = \App\Support\AdminAccess::homeRoute($bottomAdmin);
    $bottomItems = collect([
        ['route'=>'admin.restaurants','label'=>'রেস্টুরেন্ট','icon'=>'fa-store'],
        ['route'=>'admin.orders','label'=>'অর্ডার','icon'=>'fa-receipt'],
        ['route'=>'admin.support','label'=>'সাপোর্ট','icon'=>'fa-headset'],
        ['route'=>'admin.customers','label'=>'কাস্টমার','icon'=>'fa-users'],
        ['route'=>'admin.food-listings','label'=>'লিস্টিং','icon'=>'fa-bowl-food'],
        ['route'=>'admin.payouts','label'=>'পেআউট','icon'=>'fa-wallet'],
        ['route'=>'admin.reports','label'=>'রিপোর্ট','icon'=>'fa-chart-line'],
        ['route'=>'admin.settings','label'=>'সেটিংস','icon'=>'fa-gear'],
    ])->filter(fn($item)=>\App\Support\AdminAccess::allowsRoute($bottomAdmin,$item['route']))->take(3);
@endphp
<nav class="admin-bottom-nav" aria-label="অ্যাডমিনের দ্রুত নেভিগেশন">
    <a href="{{ route($bottomHome) }}" @class(['active'=>request()->routeIs($bottomHome)]) @if(request()->routeIs($bottomHome)) aria-current="page" @endif><i class="fa-solid fa-house" aria-hidden="true"></i><span>{{ $bottomAdmin->is_super_admin ? 'হোম' : 'আমার কাজ' }}</span></a>
    @foreach($bottomItems as $item)
    <a href="{{ route($item['route']) }}" @class(['active'=>request()->routeIs($item['route'].'*')]) @if(request()->routeIs($item['route'].'*')) aria-current="page" @endif><i class="fa-solid {{ $item['icon'] }}" aria-hidden="true"></i><span>{{ $item['label'] }}</span></a>
    @endforeach
    <button type="button" data-admin-menu aria-controls="admin-sidebar" aria-expanded="false"><i class="fa-solid fa-bars" aria-hidden="true"></i><span>আরও</span></button>
</nav>
