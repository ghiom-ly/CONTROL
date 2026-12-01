<x-layouts.app title="إشعارات تيليجرام">
    <x-page-header title="الإعدادات" subtitle="التنبيهات المهمة توصلك إشعار على الهاتف عن طريق بوت تيليجرام"/>
    @include('settings._tabs')

    <div class="max-w-3xl space-y-5">
        {{-- ١) البوت --}}
        <section class="card p-5 space-y-3">
            <h2 class="card-title">١) البوت</h2>
            @if($configured)
                <p class="text-sm">البوت مربوط: <b class="ltr inline-block">{{ '@'.$username }}</b></p>
                <form method="POST" action="{{ route('settings.telegram.token') }}">@csrf<input type="hidden" name="remove" value="1"><button class="btn btn-light btn-sm text-red-600">حذف المفتاح وإيقاف الإشعارات</button></form>
            @else
                <ol class="list-decimal space-y-1 pe-5 text-sm leading-7 text-slate-600">
                    <li>افتح تيليجرام وابحث عن <b class="ltr inline-block">@BotFather</b> (عليه علامة التوثيق الزرقاء).</li>
                    <li>ابعتله <b class="ltr inline-block">/newbot</b>، واختار اسم للبوت، وبعدها اسم مستخدم ينتهي بـ <b class="ltr inline-block">bot</b>.</li>
                    <li>BotFather يعطيك <b>مفتاح</b> (أرقام ثم نقطتين ثم حروف) — انسخه والصقه هنا. ما تبعتهوش لحد.</li>
                </ol>
            @endif
            <form method="POST" action="{{ route('settings.telegram.token') }}" class="flex flex-wrap items-end gap-2">
                @csrf
                <div class="grow">
                    <label class="label" for="token">{{ $configured ? 'تبديل المفتاح' : 'مفتاح البوت' }}</label>
                    <input id="token" name="token" type="password" autocomplete="off" class="input ltr" placeholder="123456789:AA…">
                    @error('token')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <button class="btn btn-primary">حفظ المفتاح</button>
            </form>
            <p class="hint">المفتاح يتحفظ مشفّر، وما يطلعش في الصفحة بعد الحفظ.</p>
        </section>

        {{-- ٢) الربط --}}
        <section class="card p-5 space-y-3 {{ $configured ? '' : 'opacity-50 pointer-events-none' }}">
            <h2 class="card-title">٢) ربط الهواتف</h2>
            <p class="text-sm text-slate-600">كل مسؤول يفتح رابط الربط متاعه من هاتفه ويضغط <b>«ابدأ» (Start)</b>، وبعدها اضغط <b>«تحقّق من الربط»</b>.</p>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>المسؤول</th><th>الحالة</th><th></th></tr></thead>
                    <tbody>
                    @foreach($recipients as $u)
                        <tr>
                            <td class="font-bold">{{ $u->name }}</td>
                            <td>
                                @if($u->telegram_chat_id)<span class="font-semibold text-emerald-700">مربوط ✓</span>
                                @elseif($u->telegram_link_code && $username)
                                    <a href="https://t.me/{{ $username }}?start={{ $u->telegram_link_code }}" target="_blank" rel="noopener" class="btn btn-accent btn-sm">فتح رابط الربط</a>
                                @else<span class="text-slate-400">مش مربوط</span>@endif
                            </td>
                            <td class="whitespace-nowrap">
                                @if($u->telegram_chat_id)
                                    <form method="POST" action="{{ route('settings.telegram.unlink', $u) }}" class="inline">@csrf<button class="btn btn-light btn-sm">فك الربط</button></form>
                                @else
                                    <form method="POST" action="{{ route('settings.telegram.link', $u) }}" class="inline">@csrf<button class="btn btn-light btn-sm">{{ $u->telegram_link_code ? 'رابط جديد' : 'إنشاء رابط ربط' }}</button></form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="flex flex-wrap gap-2">
                <form method="POST" action="{{ route('settings.telegram.sync') }}">@csrf<button class="btn btn-primary">تحقّق من الربط</button></form>
                @if(auth()->user()->telegram_chat_id)
                    <form method="POST" action="{{ route('settings.telegram.test') }}">@csrf<button class="btn btn-light">ابعتلي رسالة تجربة</button></form>
                @endif
            </div>
        </section>

        {{-- ٣) المستوى --}}
        <section class="card p-5 space-y-3 {{ $configured ? '' : 'opacity-50 pointer-events-none' }}">
            <h2 class="card-title">٣) أنهي تنبيهات توصل إشعار</h2>
            <form method="POST" action="{{ route('settings.telegram.level') }}" class="flex flex-wrap items-end gap-2">
                @csrf
                <select name="level" class="input !w-72" aria-label="المستوى">
                    @foreach(['critical' => 'الحرجة بس', 'important' => 'الحرجة والمهمة', 'warning' => 'الحرجة والمهمة والتحذيرات', 'info' => 'كل التنبيهات'] as $v => $l)
                        <option value="{{ $v }}" @selected($minLevel === $v)>{{ $l }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary">حفظ</button>
            </form>
            <p class="hint">تيجيك رسالة وحدة تلخّص التنبيهات الجديدة في كل فحص — مش رسالة لكل تنبيه.</p>
        </section>
    </div>
</x-layouts.app>
