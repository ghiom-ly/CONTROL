@php
    $user = auth()->user();
    $pendingRequests = $user->hasPermission('attendance.manage') ? \App\Models\LeaveRequest::where('status', 'pending')->count() : 0;
    $isEmployee = $user->role?->name === \App\Models\Role::EMPLOYEE;
    $pendingTopups = $user->isSuperAdmin() ? \App\Models\TopupRequest::where('status', 'pending')->count() : 0;
    $openAlerts = $user->hasPermission('analytics.view') ? \App\Models\Alert::where('status', 'open')->count() : 0;
    // أقسام القائمة: [مفتاح, عنوان القسم (null = رابط مفرد بدون قسم), أيقونة, [الروابط]]
    // كل رابط: [label, icon, route, params, permission, active pattern, badge]
    $groups = [
        ['home', null, 'dashboard', [
            ['لوحة التحكم', 'dashboard', 'dashboard', [], 'dashboard.view', 'dashboard', 0],
        ]],
        ['stores', 'المتاجر', 'store', [
            ['إدارة المتاجر', 'store', 'stores.index', [], 'stores.view', 'stores.index|stores.show|stores.import*', 0],
            ['تعيين المتاجر', 'users', 'stores.assignment', [], 'stores.manage', 'stores.assignment*', 0],
            ['رسائل المتاجر', 'phone', 'messages.templates.index', [], 'messages.send', 'messages.*|stores.message*', 0],
        ]],
        ['reports', 'التقارير', 'report', [
            ['التقارير اليومية', 'report', 'reports.index', [], 'reports.create|reports.view_all', 'reports.index|reports.show|reports.edit', 0],
            ['إدخال تقرير جديد', 'plus-doc', 'reports.create', [], 'reports.create', 'reports.create', 0],
            ['مراجعة التقارير', 'check-circle', 'reports.review.queue', [], 'reports.review', 'reports.review.*', 0],
            ['التقارير الإدارية', 'document-chart', 'reports-center.index', [], 'exports.generate', 'reports-center.*', 0],
        ]],
        ['shipments', 'الشحنات والأكواد', 'truck', [
            ['الأكواد المفتوحة', 'alert', 'open-codes.index', [], 'shipments.view', 'open-codes.*', 0],
            ['البحث بالكود', 'search', 'shipments.index', [], 'shipments.view|shipments.lookup', 'shipments.*', 0],
            ['استيراد الملفات', 'upload', 'imports.index', [], 'imports.view_all', 'imports.*', 0],
        ]],
        ['followup', 'المتابعة والتحليل', 'chart', [
            ['سجل الاتصالات', 'phone', 'contacts.index', [], 'contacts.view', 'contacts.*', 0],
            ['إدارة المشكلات', 'alert', 'issues.index', [], 'issues.view', 'issues.*', 0],
            ['التنبيهات'.($openAlerts ? " ({$openAlerts})" : ''), 'bell', 'alerts.index', [], 'analytics.view', 'alerts.*', $openAlerts],
            ['التحليلات', 'chart', 'analytics.index', [], 'analytics.view', 'analytics.*', 0],
        ]],
        ['staff', 'الموظفون', 'users', [
            ['الموظفون', 'users', 'users.index', [], 'users.view', 'users.*', 0],
            ['الحضور والانصراف', 'clock', 'attendance.index', [], 'users.view', 'attendance.*', 0],
            ['طلبات الإجازة والأعذار'.($pendingRequests ? " ({$pendingRequests})" : ''), 'calendar', 'leave-requests.index', [], 'attendance.manage', 'leave-requests.*', $pendingRequests],
            ...($user->isSuperAdmin() ? [['الرواتب', 'chart', 'payroll.index', [], 'dashboard.view', 'payroll.*', 0]] : []),
            ...($user->isSuperAdmin() ? [['طلبات كروت التعبئة'.($pendingTopups ? " ({$pendingTopups})" : ''), 'phone', 'topups.index', [], 'dashboard.view', 'topups.*', $pendingTopups]] : []),
        ]],
        ['mine', 'طلباتي', 'user', [
            ...($isEmployee ? [['طلباتي (إجازة / عذر)', 'calendar', 'my-requests.index', [], 'dashboard.view', 'my-requests.*', 0]] : []),
            ...(! $user->isSuperAdmin() ? [['كروت التعبئة', 'phone', 'my-topups.index', [], 'dashboard.view', 'my-topups.*', 0]] : []),
        ]],
        ['system', 'النظام', 'cog', [
            ['الإعدادات', 'cog', 'settings.index', [], 'settings.manage', 'settings.*', 0],
            ['سجل العمليات', 'history', 'audit.index', [], 'audit.view', 'audit.*', 0],
            ['دليل الاستخدام', 'document-chart', 'help', [], 'dashboard.view', 'help', 0],
        ]],
    ];
    $allowed = fn ($perm) => collect(explode('|', $perm))->contains(fn ($p) => $user->hasPermission($p));
    $isActive = fn ($pattern) => request()->routeIs(...explode('|', $pattern));
    // نحذف الروابط غير المسموحة، ثم الأقسام الفارغة
    $groups = collect($groups)
        ->map(fn ($g) => [$g[0], $g[1], $g[2], array_values(array_filter($g[3], fn ($i) => $allowed($i[4])))])
        ->filter(fn ($g) => count($g[3]) > 0)
        ->values();
@endphp

{{-- خلفية الجوال --}}
<div x-show="$store.layout.mobileOpen" x-cloak x-transition.opacity class="fixed inset-0 z-30 bg-navy-950/50 lg:hidden"
     x-on:click="$store.layout.mobileOpen = false"></div>

<aside class="fixed inset-y-0 start-0 z-40 flex w-72 translate-x-full flex-col bg-navy-900 text-white transition-all duration-300 lg:translate-x-0
              bg-[radial-gradient(120%_60%_at_100%_0%,rgba(244,114,22,.12),transparent_60%)]"
       :class="{ 'translate-x-0!': $store.layout.mobileOpen, 'lg:w-20!': $store.layout.collapsed && ! $store.layout.mobileOpen }">
    <div class="flex h-16 items-center gap-3 px-5 border-b border-white/10">
        <div class="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-500 font-extrabold text-lg shadow-lg shadow-brand-500/30">ن</div>
        <div class="min-w-0" x-show="!$store.layout.collapsed || $store.layout.mobileOpen">
            <p class="truncate text-sm font-extrabold tracking-wide ltr text-right">NOURS STORE MONITORING</p>
            <p class="text-xs text-navy-200">{{ \App\Models\SystemSetting::get('company_name', 'شركة النورس') }}</p>
        </div>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1">
        @foreach($groups as [$key, $title, $groupIcon, $items])
            @php
                $groupActive = collect($items)->contains(fn ($i) => $isActive($i[5]));
                $groupBadge = collect($items)->sum(fn ($i) => $i[6]);
            @endphp

            @if($title === null)
                @foreach($items as [$label, $icon, $route, $params, $perm, $pattern, $badge])
                    <a href="{{ route($route, $params) }}" class="nav-link {{ $isActive($pattern) ? 'active' : '' }}" title="{{ $label }}">
                        <x-icon :name="$icon" class="nav-icon size-5 shrink-0"/>
                        <span class="flex-1 truncate" x-show="!$store.layout.collapsed || $store.layout.mobileOpen">{{ $label }}</span>
                    </a>
                @endforeach
            @else
                <div x-data="{
                        key: 'nours.nav.{{ $key }}',
                        open: {{ $groupActive ? 'true' : 'false' }},
                        init() { if (! this.open) { try { this.open = localStorage.getItem(this.key) === '1' } catch (e) {} } },
                        toggle() { this.open = ! this.open; try { localStorage.setItem(this.key, this.open ? '1' : '0') } catch (e) {} },
                        get flat() { return $store.layout.collapsed && ! $store.layout.mobileOpen },
                     }" class="pt-1">
                    {{-- عنوان القسم --}}
                    <button type="button" x-show="! flat" x-on:click="toggle()" :aria-expanded="open"
                            class="nav-link w-full {{ $groupActive ? 'text-white' : '' }}">
                        <x-icon :name="$groupIcon" class="nav-icon size-5 shrink-0 {{ $groupActive ? 'text-brand-400' : '' }}"/>
                        <span class="flex-1 truncate text-start">{{ $title }}</span>
                        @if($groupBadge)
                            <span x-show="! open" class="rounded-full bg-brand-500 px-1.5 text-[11px] font-bold leading-5">{{ $groupBadge }}</span>
                        @endif
                        <x-icon name="chevron-down" class="size-4 shrink-0 text-navy-300 transition-transform duration-200" x-bind:class="open ? 'rotate-180' : ''"/>
                    </button>
                    {{-- فاصل بين الأقسام لما القائمة مصغّرة --}}
                    <div x-show="flat" x-cloak class="mx-3 my-2 border-t border-white/10"></div>

                    {{-- روابط القسم --}}
                    <div x-show="open || flat" x-transition.opacity.duration.150ms
                         class="space-y-1" :class="flat ? '' : 'ms-4 border-s border-white/10 ps-2 mt-1'">
                        @foreach($items as [$label, $icon, $route, $params, $perm, $pattern, $badge])
                            <a href="{{ route($route, $params) }}" class="nav-link {{ $isActive($pattern) ? 'active' : '' }}" title="{{ $label }}">
                                <x-icon :name="$icon" class="nav-icon size-5 shrink-0"/>
                                <span class="flex-1 truncate" x-show="!$store.layout.collapsed || $store.layout.mobileOpen">{{ $label }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    </nav>

    <div class="border-t border-white/10 p-3">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="nav-link w-full" title="تسجيل الخروج">
                <x-icon name="logout" class="size-5 shrink-0"/>
                <span x-show="!$store.layout.collapsed || $store.layout.mobileOpen">تسجيل الخروج</span>
            </button>
        </form>
    </div>
</aside>
