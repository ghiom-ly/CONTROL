<?php

namespace App\Http\Controllers\Settings;

use App\Alerts\AlertEngine;
use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Models\User;
use App\Support\Telegram;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** إعداد إشعارات تيليجرام: مفتاح البوت، ربط المسؤولين، المستوى، ورسالة تجربة */
class TelegramController extends Controller
{
    public function index(): View
    {
        $this->authorize('settings.manage');

        return view('settings.telegram', [
            'configured' => Telegram::configured(),
            'username' => SystemSetting::get('telegram_bot_username'),
            'minLevel' => SystemSetting::get('telegram_min_level', 'important'),
            'recipients' => AlertEngine::recipients(),
        ]);
    }

    public function saveToken(Request $request): RedirectResponse
    {
        $this->authorize('settings.manage');
        if ($request->boolean('remove')) {
            Telegram::saveToken(null, null);

            return back()->with('success', 'تم حذف مفتاح البوت — الإشعارات وقفت.');
        }

        $token = trim((string) $request->validate(['token' => ['required', 'string', 'max:100']])['token']);
        if (! preg_match('/^\d{5,12}:[A-Za-z0-9_-]{30,}$/', $token)) {
            throw ValidationException::withMessages(['token' => 'هذا مش مفتاح بوت. المفتاح يجيك من BotFather وشكله: أرقام ثم نقطتين ثم حروف.']);
        }
        $me = Telegram::call('getMe', [], $token);
        if (! $me || empty($me['username'])) {
            throw ValidationException::withMessages(['token' => 'تيليجرام رفض المفتاح — انسخه من BotFather مرة ثانية كامل.']);
        }
        Telegram::saveToken($token, $me['username']);

        return back()->with('success', 'تم ربط البوت @'.$me['username'].'.');
    }

    public function level(Request $request): RedirectResponse
    {
        $this->authorize('settings.manage');
        $level = $request->validate(['level' => ['required', 'in:critical,important,warning,info']])['level'];
        SystemSetting::where('key', 'telegram_min_level')->first()?->update(['value' => $level]);

        return back()->with('success', 'تم حفظ مستوى الإشعارات.');
    }

    public function link(User $user): RedirectResponse
    {
        $this->authorize('settings.manage');
        abort_unless(AlertEngine::recipients()->contains('id', $user->id), 404);
        $user->forceFill(['telegram_link_code' => Str::random(24)])->save();

        return back()->with('success', 'افتح رابط الربط من هاتف '.$user->name.' واضغط «ابدأ» (Start)، بعدها اضغط «تحقّق من الربط».');
    }

    public function unlink(User $user): RedirectResponse
    {
        $this->authorize('settings.manage');
        $user->forceFill(['telegram_chat_id' => null, 'telegram_link_code' => null])->save();

        return back()->with('success', 'تم فك ربط تيليجرام عن '.$user->name.'.');
    }

    public function sync(): RedirectResponse
    {
        $this->authorize('settings.manage');
        $linked = Telegram::syncLinks();

        return back()->with($linked ? 'success' : 'error', $linked
            ? 'انربط: '.implode('، ', $linked).'.'
            : 'ما لقيناش ربط جديد. تأكد إنك فتحت رابط الربط وضغطت «ابدأ» (Start) في تيليجرام، وبعدها جرّب مرة ثانية.');
    }

    public function test(Request $request): RedirectResponse
    {
        $this->authorize('settings.manage');
        $chat = $request->user()->telegram_chat_id;
        if (! $chat) {
            return back()->with('error', 'حسابك مش مربوط بتيليجرام لين توا.');
        }
        $ok = Telegram::send($chat, '🔔 رسالة تجربة من منظومة '.e(SystemSetting::get('company_name', 'NOURS')).' — الإشعارات شغالة.');

        return back()->with($ok ? 'success' : 'error', $ok ? 'انبعتت رسالة التجربة — شوف تيليجرام.' : 'ما قدرناش نبعتوا — تأكد إنك ما سكّرتش البوت.');
    }
}
