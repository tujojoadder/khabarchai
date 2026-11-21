<header class="topbar">
    <button class="topbar-toggle" id="sidebarToggle" type="button" aria-label="সাইডবার টগল">
        <i class="fa-solid fa-bars"></i>
    </button>

    @if(auth('admin')->user()->canAccess('restaurants.view') || auth('admin')->user()->canAccess('customers.view') || auth('admin')->user()->canAccess('orders.view'))
    <form class="topbar-search" method="GET" action="{{ route('admin.search') }}">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" name="q" maxlength="100" value="{{ request('q') }}" placeholder="রেস্টুরেন্ট, অর্ডার বা কাস্টমার খুঁজুন...">
    </form>
    @endif

    <div class="topbar-actions">
        

        <div class="dropdown">
            <div class="admin-profile" data-bs-toggle="dropdown" aria-expanded="false">
                <img src="{{ asset('assets/images/avater.png') }}"
                    alt="অ্যাডমিন প্রোফাইল ছবি">
                <div class="d-none d-sm-block">
                    <div class="admin-name">{{ auth('admin')->user()->name ?? 'অ্যাডমিন' }}</div>
                    <div class="admin-role">{{ auth('admin')->user()->is_super_admin ? 'পূর্ণ অ্যাডমিন' : 'স্টাফ account' }}</div>
                </div>
            </div>

            <ul class="dropdown-menu dropdown-menu-end action-dropdown" style="min-width:200px;">
                <li><a class="dropdown-item" href="{{ url('admin/profile') }}"><i class="fa-regular fa-user"></i> আমার
                        প্রোফাইল</a></li>
                @if(auth('admin')->user()->canAccess('settings.view'))<li><a class="dropdown-item" href="{{ url('admin/settings') }}"><i class="fa-solid fa-gear"></i>
                        সেটিংস</a></li>@endif
                <li>
                    <hr class="dropdown-divider">
                </li>
                <li>
                    <form method="POST" action="{{ url('admin/logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger">
                            <i class="fa-solid fa-right-from-bracket"></i> লগ-আউট
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
