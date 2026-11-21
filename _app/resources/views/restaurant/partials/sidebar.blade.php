<aside class="rest-sidebar">

    {{-- Brand --}}
    <a class="brand" href="{{ route('restaurant.dashboard') }}">
        <img height="45" width="45" src="{{ asset('assets/images/restaurant-icon-v2.png') }}" alt="লোগো" class="brand-logo">

        <span>
            {{ auth('restaurant')->user()->name ?? 'পার্টনার' }}
            <small>পার্টনার প্যানেল</small>
        </span>
    </a>

    <nav class="nav flex-column no-scrollbar">

        {{-- Dashboard --}}
        <a class="nav-link {{ request()->routeIs('restaurant.dashboard') ? 'active' : '' }}"
            href="{{ route('restaurant.dashboard') }}">
            <i class="fa-solid fa-gauge-high"></i>
            ড্যাশবোর্ড
        </a>


        {{-- Listings --}}
        <a class="nav-link {{ request()->routeIs('restaurant.food-listing.index') ? 'active' : '' }}"
            href="{{ route('restaurant.food-listing.index') }}">

            <i class="fa-solid fa-box-open"></i>
            লিস্টিং

            @if (($activeListingsCount ?? 0) > 0)
                <span class="count">{{ $activeListingsCount }}</span>
            @endif

        </a>


        {{-- Orders --}}
        <a class="nav-link {{ request()->routeIs('restaurant.order.index') ? 'active' : '' }}"
            href="{{ route('restaurant.order.index') }}">

            <i class="fa-solid fa-receipt"></i>
            অর্ডার

            @if (($pendingOrdersCount ?? 0) > 0)
                <span class="count">{{ $pendingOrdersCount }}</span>
            @endif

        </a>


        {{-- Payouts --}}
        <a class="nav-link {{ request()->routeIs('restaurant.payout.index') ? 'active' : '' }}"
            href="{{ route('restaurant.payout.index') }}">

            <i class="fa-solid fa-wallet"></i>
            আয়

        </a>


        {{-- Create Listing --}}
        <a class="nav-link {{ request()->routeIs('restaurant.food-listings.create') ? 'active' : '' }}"
            href="{{ route('restaurant.food-listings.create') }}">

            <i class="fa-solid fa-plus"></i>
            নতুন লিস্টিং

        </a>



        {{-- Profile --}}
        <a class="nav-link {{ request()->routeIs('restaurant.profile.index') ? 'active' : '' }}"
            href="{{ route('restaurant.profile.index') }}">

            <i class="fa-solid fa-store"></i>
            দোকানের তথ্য

        </a>


        {{-- Support --}}
        <a class="nav-link {{ request()->routeIs('restaurant.support.*') ? 'active' : '' }}"
            href="{{ route('restaurant.support.index') }}">

            <i class="fa-solid fa-circle-question"></i>
            সাপোর্ট

        </a>


        <a class="nav-link {{ request()->routeIs('restaurant.faq') ? 'active' : '' }}" href="{{ route('restaurant.faq') }}">
            <i class="fa-solid fa-book-open"></i>
            সাধারণ প্রশ্ন (FAQ)
        </a>

        {{-- Notification --}}
        


        {{-- Logout --}}
        <a class="nav-link logout" href="{{ route('restaurant.logout') }}"
            onclick="event.preventDefault(); document.getElementById('rest-logout-form').submit();">

            <i class="fa-solid fa-right-from-bracket"></i>
            লগআউট

        </a>


        {{-- Logout Form --}}
        <form id="rest-logout-form" action="{{ route('restaurant.logout') }}" method="POST" class="d-none">

            @csrf

        </form>

    </nav>


    @if(auth('restaurant')->user()->opening_hours)
    <div class="side-foot"><small>দোকানের সময়</small><div>{{ auth('restaurant')->user()->opening_hours }}</div></div>
    @endif
</aside>
