<x-layouts.app title="الأكواد المفتوحة">
    <x-page-header title="الأكواد المفتوحة" subtitle="أكواد غير مُجاب عليها من التقارير المعتمدة — مجمّعة حسب المتجر"/>

    <div class="mb-4 flex gap-2">
        <a href="{{ route('open-codes.index', array_merge($filters, ['tab' => 'customer'])) }}" class="btn {{ $tab === 'customer' ? 'btn-primary' : 'btn-light' }}">لتحويلها للمتاجر (الزبون لم يرد) — {{ $counts['customer'] }}</a>
        <a href="{{ route('open-codes.index', array_merge($filters, ['tab' => 'courier'])) }}" class="btn {{ $tab === 'courier' ? 'btn-primary' : 'btn-light' }}">عالقة مع المناديب — {{ $counts['courier'] }}</a>
    </div>

    <form method="GET" class="card mb-5 flex flex-col gap-3 p-4 md:flex-row md:items-end" data-no-loading>
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div class="md:w-56">
            <label class="label">المتجر</label>
            <select name="store_id" class="input"><option value="">الكل</option>
                @foreach($stores as $s)<option value="{{ $s->id }}" @selected(($filters['store_id'] ?? null) == $s->id)>{{ $s->name }}</option>@endforeach
            </select>
        </div>
        @if($users->isNotEmpty())
            <div class="md:w-48">
                <label class="label">الموظف</label>
                <select name="user_id" class="input"><option value="">الكل</option>
                    @foreach($users as $u)<option value="{{ $u->id }}" @selected(($filters['user_id'] ?? null) == $u->id)>{{ $u->name }}</option>@endforeach
                </select>
            </div>
        @endif
        @if($tab === 'courier' && $branches->isNotEmpty())
            <div class="md:w-44">
                <label class="label">الفرع</label>
                <select name="branch_id" class="input"><option value="">الكل</option>
                    <option value="none" @selected(($filters['branch_id'] ?? null) === 'none')>بدون فرع</option>
                    @foreach($branches as $b)<option value="{{ $b->id }}" @selected(($filters['branch_id'] ?? null) == $b->id)>{{ $b->name }}</option>@endforeach
                </select>
            </div>
        @endif
        <div><label class="label">من</label><input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="input"></div>
        <div><label class="label">إلى</label><input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="input"></div>
        <div class="flex gap-2"><button class="btn btn-primary">تصفية</button><a href="{{ route('open-codes.index', ['tab' => $tab]) }}" class="btn btn-light">مسح</a></div>
    </form>

    @if($tab === 'courier' && $branches->isNotEmpty() && $byBranch->isNotEmpty())
        <section class="card mb-5 p-4">
            <h2 class="card-title mb-1">حسب الفرع</h2>
            <p class="hint mb-3">افتح الكود من صفحة الشحنة، شوف فرعه، واختاره في خانة «الفرع» جنب الكود. بعدها ابعت أكواد كل فرع لمسؤول مناديبه دفعة وحدة.</p>
            <div class="flex flex-wrap gap-2">
                @foreach($branches as $b)
                    @if($byBranch->has($b->id))
                        <div class="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2">
                            <a href="{{ route('open-codes.index', array_merge($filters, ['tab' => 'courier', 'branch_id' => $b->id])) }}" class="font-bold text-navy-900 hover:underline">{{ $b->name }}</a>
                            <span class="tabular-nums text-sm text-slate-500">{{ $byBranch[$b->id] }}</span>
                            <a href="{{ route('open-codes.branch-message', ['branch_id' => $b->id, 'by_branch' => 1]) }}" class="btn btn-accent btn-sm"><x-icon name="phone" class="size-4"/> إرسال لمسؤول المناديب</a>
                        </div>
                    @endif
                @endforeach
                @if($byBranch->has('') || $byBranch->keys()->contains(null))
                    <a href="{{ route('open-codes.index', array_merge($filters, ['tab' => 'courier', 'branch_id' => 'none'])) }}" class="flex items-center gap-2 rounded-xl border border-dashed border-amber-300 px-3 py-2 text-amber-800 hover:bg-amber-50">
                        <span class="font-bold">بدون فرع</span><span class="tabular-nums text-sm">{{ $byBranch[''] ?? 0 }}</span>
                    </a>
                @endif
            </div>
        </section>
    @endif

    @if($groups->isEmpty())
        <div class="card"><x-empty-state title="لا توجد أكواد مفتوحة" icon="check-circle"/></div>
    @endif

    @php $openCodesTemplate = auth()->user()->can('messages.send') ? \App\Models\MessageTemplate::where('status', 'approved')->where('type', 'open_codes')->value('id') : null; @endphp
    @foreach($groups as $storeId => $items)
        @php $store = $items->first()->store; @endphp
        <form method="POST" action="{{ route('open-codes.mark') }}" class="card mb-4" x-data="{ all: false, branch: '' }">
            @csrf
            <div class="card-header">
                <h3 class="card-title">{{ $store->name }} <span class="text-sm text-slate-400">({{ $items->count() }})</span></h3>
                @if($tab === 'customer' && $openCodesTemplate)
                    @can('messages.send')
                        <a href="{{ route('stores.message', ['store' => $store, 'template_id' => $openCodesTemplate, 'codes' => $items->pluck('code')->all()]) }}" class="btn btn-accent btn-sm ms-auto"><x-icon name="phone" class="size-4"/> إرسال للمتجر</a>
                    @endcan
                @endif
                <button type="button" class="btn btn-light btn-sm" x-data="{ done: false }"
                        x-on:click="navigator.clipboard.writeText(@js($items->pluck('code')->implode(' '))); done = true; setTimeout(() => done = false, 2000)">
                    <span x-text="done ? 'تم النسخ ✓' : 'نسخ الأكواد'"></span>
                </button>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr>
                        @if($canMark || $tab === 'courier')<th><input type="checkbox" x-model="all" class="size-4" aria-label="تحديد الكل"></th>@endif
                        <th>الكود</th>@if($tab === 'courier' && $branches->isNotEmpty())<th>الفرع والمندوب</th>@endif<th>الحالة</th><th>آخر متابعة</th><th>الموظف</th><th>عدد المتابعات</th>
                    </tr></thead>
                    <tbody>
                    @foreach($items as $s)
                        <tr>
                            @if($canMark || $tab === 'courier')<td><input type="checkbox" name="shipment_ids[]" value="{{ $s->id }}" :checked="all" class="size-4"></td>@endif
                            <td class="text-right font-bold"><x-code :code="$s->code"/></td>
                            @if($tab === 'courier' && $branches->isNotEmpty())
                                <td x-data="{ st: '', save(field, value) { st = '…'; fetch({{ \Illuminate\Support\Js::from(route('open-codes.assign-branch')) }}, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': {{ \Illuminate\Support\Js::from(csrf_token()) }} }, body: JSON.stringify({ shipment_ids: [{{ $s->id }}], [field]: value || null }) }).then(r => st = r.ok ? '✓' : (r.status === 422 ? 'رقم غلط' : '✗')).catch(() => st = '✗') } }">
                                    <div class="flex flex-wrap items-center gap-1">
                                        <select class="input !w-32 !py-1 text-sm" aria-label="فرع {{ $s->code }}" x-on:change="save('branch_id', $event.target.value)">
                                            <option value="">الفرع…</option>
                                            @foreach($branches as $b)<option value="{{ $b->id }}" @selected($s->branch_id === $b->id)>{{ $b->name }}</option>@endforeach
                                        </select>
                                        <input class="input !w-28 !py-1 text-sm" value="{{ $s->courier_name }}" placeholder="اسم المندوب" maxlength="100" aria-label="اسم مندوب {{ $s->code }}"
                                               x-on:keydown.enter.prevent="$el.blur()" x-on:change="save('courier_name', $event.target.value)">
                                        <input class="input ltr !w-28 !py-1 text-sm" value="{{ $s->courier_phone }}" placeholder="09xxxxxxxx" maxlength="30" inputmode="tel" aria-label="رقم مندوب {{ $s->code }}"
                                               x-on:keydown.enter.prevent="$el.blur()" x-on:change="save('courier_phone', $event.target.value)">
                                        <span class="text-xs" :class="st === '✓' || st === '…' ? 'text-emerald-600' : 'text-red-600'" x-text="st"></span>
                                    </div>
                                </td>
                            @endif
                            <td><x-badge :enum="$s->processing_status"/></td>
                            <td class="text-xs">{{ $s->last_followup_at?->format('Y/m/d H:i') ?? '—' }}</td>
                            <td>{{ $s->lastFollowupUser?->name ?? '—' }}</td>
                            <td class="tabular-nums">{{ $s->followups_count }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if($tab === 'courier')
                <div class="flex flex-wrap items-center gap-2 p-4 border-t border-slate-100">
                    @if($branches->isEmpty())
                        <span class="text-sm text-slate-500">لإرسال الأكواد لمسؤول المناديب سجّل الفروع أولاً@can('settings.manage') من <a href="{{ route('settings.branches') }}" class="underline">الإعدادات ← الفروع</a>@endcan.</span>
                    @else
                        <select x-model="branch" name="branch_id" class="input !w-56" aria-label="الفرع">
                            <option value="">اختر الفرع…</option>
                            @foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach
                        </select>
                        <button type="button" class="btn btn-accent btn-sm" :disabled="!branch"
                                x-on:click="const boxes = [...$root.querySelectorAll('input[name=&quot;shipment_ids[]&quot;]')];
                                    const picked = boxes.filter(b => b.checked);
                                    const p = new URLSearchParams({ branch_id: branch });
                                    (picked.length ? picked : boxes).forEach(b => p.append('shipment_ids[]', b.value));
                                    window.location = {{ \Illuminate\Support\Js::from(route('open-codes.branch-message')) }} + '?' + p">
                            <x-icon name="phone" class="size-4"/> إرسال لمسؤول المناديب
                        </button>
                        <input name="courier_name" class="input !w-36" placeholder="اسم المندوب" maxlength="100" aria-label="اسم المندوب" x-on:keydown.enter.prevent>
                        <input name="courier_phone" class="input ltr !w-36" placeholder="09xxxxxxxx" maxlength="30" inputmode="tel" aria-label="رقم المندوب" x-on:keydown.enter.prevent>
                        <button type="submit" formaction="{{ route('open-codes.assign-branch') }}" class="btn btn-light btn-sm">حفظ للأكواد المحددة</button>
                        <span class="text-xs text-slate-400">الإرسال بدون تحديد = كل أكواد المتجر. الحفظ: الخانات الفاضية ما تتغيرش.</span>
                    @endif
                </div>
            @endif
            @if($canMark)
                <div class="flex flex-wrap items-center gap-2 p-4 border-t border-slate-100">
                    <input name="note" class="input !w-72" placeholder="ملاحظة (اختياري)" maxlength="500">
                    <input type="hidden" name="action" value="forwarded" x-ref="action">
                    <button class="btn btn-light btn-sm" x-on:click="$refs.action.value = 'forwarded'">تم التحويل للمتجر</button>
                    <button class="btn btn-accent btn-sm" x-on:click="$refs.action.value = 'resolved'">تم الحل</button>
                </div>
            @endif
        </form>
    @endforeach
</x-layouts.app>
