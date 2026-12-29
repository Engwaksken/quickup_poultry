@php
    // [label, icon, route to open, route pattern that marks it active, menu permission (null = everyone)]
    $groups = $user && $user->isMember()
        ? [
            'Main' => [['Dashboard', 'table-cells-large', 'member.dashboard', 'member.dashboard', null]],
            'My Account' => [
                ['My Birds', 'dove', 'member.birds', 'member.birds', null],
                ['My Payments', 'money-bill-wave', 'member.payments', 'member.payments', null],
                ['My Chat', 'comments', 'member.chat', 'member.chat', null],
            ],
            'Help' => [['Guide Videos', 'circle-play', 'videos.index', 'videos.*', null]],
        ]
        : [
            'Main' => [['Dashboard', 'table-cells-large', 'dashboard', 'dashboard', null]],
            'Farm' => [
                ['Birds', 'dove', 'birds.index', 'birds.*', 'birds'],
                ['Crops', 'seedling', 'crops.index', 'crops.*', 'crops'],
                ['Products & Stock', 'basket-shopping', 'products.index', 'products.*', 'products'],
                ['Product Categories', 'tags', 'categories.index', 'categories.*', 'products'],
                ['Farm Assets', 'tractor', 'assets.index', 'assets.*', 'assets'],
            ],
            'Money' => [
                ['Sales', 'cart-shopping', 'sales.index', 'sales.*', 'sales'],
                ['Expenses', 'money-bill-wave', 'expenses.index', 'expenses.*', 'expenses'],
                ['Income Sources & Loans', 'hand-holding-dollar', 'funding.index', 'funding.*', 'funding'],
                ['Investments', 'chart-line', 'investments.index', 'investments.*', 'investments'],
                ['Donations', 'gift', 'donations.index', 'donations.*', 'donations'],
                ['Fees', 'credit-card', 'fees.index', 'fees.*', 'fees'],
            ],
            'Reports' => [
                ['Financial Reports', 'chart-column', 'reports.index', ['reports.index', 'reports.ledger'], 'reports'],
                ['Sales by Product', 'ranking-star', 'reports.products', 'reports.products', 'reports'],
            ],
            'People' => [
                ['Members', 'users', 'members.index', 'members.*', 'members'],
                ['Member Chat', 'comments', 'chat.index', 'chat.*', null],
                ['Branches', 'building', 'branches.index', 'branches.*', 'branches'],
                ['Users', 'user-gear', 'users.index', 'users.*', 'users'],
            ],
            'Help' => [['Guide Videos', 'circle-play', 'videos.index', 'videos.*', null]],
        ];
    $unreadChats = $user ? \App\Models\ChatMessage::unreadCountFor($user) : 0;
@endphp
@foreach($groups as $group => $items)
    @php $items = array_filter($items, fn ($item) => $item[4] === null || ($user && $user->canAccessMenu($item[4]))); @endphp
    @if($items)
        <div class="nav-group">
            <span class="nav-group-label">{{ $group }}</span>
            @foreach($items as [$label, $icon, $route, $pattern, $permission])
                <a href="{{ route($route) }}" class="nav-item {{ request()->routeIs($pattern) ? 'active' : '' }}" @if(request()->routeIs($pattern)) aria-current="page" @endif><span class="nav-icon"><i class="fa-solid fa-{{ $icon }}"></i></span><span class="nav-label">{{ $label }}</span>@if($icon === 'comments')<span class="nav-badge-count" data-chat-badge @if(!$unreadChats) hidden @endif>{{ $unreadChats }}</span>@endif</a>
            @endforeach
        </div>
    @endif
@endforeach
