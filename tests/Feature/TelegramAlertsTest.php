<?php

namespace Tests\Feature;

use App\Enums\AlertLevel;
use App\Models\Alert;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use App\Support\Telegram;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** إشعارات التنبيهات على تيليجرام: بوت المالك، ربط كل مسؤول بمحادثته، وإرسال الحرجة والمهمة */
class TelegramAlertsTest extends TestCase
{
    private const TOKEN = '123456789:AAEabcdefghijklmnopqrstuvwxyz012345';

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->owner = $this->makeUser(Role::SUPER_ADMIN);
    }

    private function configureBot(): void
    {
        Telegram::saveToken(self::TOKEN, 'nours_alerts_bot');
    }

    private function alert(AlertLevel $level, string $title = 'متجر بدون متابعة'): Alert
    {
        return Alert::create(['rule_key' => 'x', 'level' => $level, 'title' => $title, 'details' => 'تفاصيل', 'fingerprint' => uniqid(),
            'status' => 'open', 'first_seen_at' => now(), 'last_seen_at' => now()]);
    }

    public function test_save_token_checks_it_with_telegram_and_stores_it_encrypted(): void
    {
        Http::fake(['api.telegram.org/bot'.self::TOKEN.'/getMe' => Http::response(['ok' => true, 'result' => ['username' => 'nours_alerts_bot']])]);
        $this->actingAs($this->owner)->post('/settings/telegram/token', ['token' => self::TOKEN])->assertRedirect()->assertSessionHasNoErrors();

        $raw = SystemSetting::where('key', 'telegram_bot_token')->value('value');
        $this->assertNotSame(self::TOKEN, $raw);
        $this->assertSame(self::TOKEN, Crypt::decryptString($raw));
        $this->assertSame('nours_alerts_bot', SystemSetting::get('telegram_bot_username'));
        $this->actingAs($this->owner)->get('/settings/telegram')->assertOk()->assertSee('nours_alerts_bot')->assertDontSee(self::TOKEN);
    }

    public function test_invalid_token_rejected(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => false, 'description' => 'Unauthorized'], 401)]);
        $this->actingAs($this->owner)->post('/settings/telegram/token', ['token' => self::TOKEN])->assertSessionHasErrors('token');
        $this->actingAs($this->owner)->post('/settings/telegram/token', ['token' => 'nonsense'])->assertSessionHasErrors('token');
        $this->assertNull(SystemSetting::get('telegram_bot_username'));
    }

    public function test_link_user_through_start_code(): void
    {
        $this->configureBot();
        $this->actingAs($this->owner)->post("/settings/telegram/link/{$this->owner->id}")->assertRedirect();
        $code = $this->owner->fresh()->telegram_link_code;
        $this->assertNotEmpty($code);
        $this->actingAs($this->owner)->get('/settings/telegram')->assertSee('https://t.me/nours_alerts_bot?start='.$code, false);

        Http::fake([
            'api.telegram.org/bot'.self::TOKEN.'/getUpdates*' => Http::response(['ok' => true, 'result' => [
                ['update_id' => 1, 'message' => ['text' => '/start wrongcode', 'chat' => ['id' => 111]]],
                ['update_id' => 2, 'message' => ['text' => '/start '.$code, 'chat' => ['id' => 555]]],
            ]]),
            'api.telegram.org/bot'.self::TOKEN.'/sendMessage' => Http::response(['ok' => true]),
        ]);
        $this->actingAs($this->owner)->post('/settings/telegram/sync')->assertRedirect()->assertSessionHas('success');
        $u = $this->owner->fresh();
        $this->assertSame('555', $u->telegram_chat_id);
        $this->assertNull($u->telegram_link_code);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/sendMessage') && $r['chat_id'] === '555');
    }

    public function test_new_critical_and_important_alerts_are_sent_to_linked_managers_only(): void
    {
        $this->configureBot();
        $this->owner->update(['telegram_chat_id' => '555']);
        $this->makeUser(Role::EMPLOYEE, ['telegram_chat_id' => '999']); // موظف عادي: ما يوصلوش
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);

        Telegram::alerts([$this->alert(AlertLevel::Critical, 'متجر متوقف'), $this->alert(AlertLevel::Important, 'تقرير متأخر'), $this->alert(AlertLevel::Info, 'معلومة')]);

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => $r['chat_id'] === '555'
            && str_contains($r['text'], 'متجر متوقف') && str_contains($r['text'], 'تقرير متأخر') && ! str_contains($r['text'], 'معلومة'));
    }

    public function test_min_level_critical_only(): void
    {
        $this->configureBot();
        SystemSetting::where('key', 'telegram_min_level')->update(['value' => 'critical']);
        $this->owner->update(['telegram_chat_id' => '555']);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);

        Telegram::alerts([$this->alert(AlertLevel::Important)]);
        Http::assertNothingSent();
    }

    public function test_nothing_sent_without_bot_and_failures_do_not_break(): void
    {
        $this->owner->update(['telegram_chat_id' => '555']);
        Telegram::alerts([$this->alert(AlertLevel::Critical)]);
        Http::assertNothingSent();

        $this->configureBot();
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => false], 500)]);
        Telegram::alerts([$this->alert(AlertLevel::Critical)]); // ما يرميش استثناء
        $this->assertTrue(true);
    }

    public function test_only_settings_managers_can_open(): void
    {
        $this->actingAs($this->makeUser())->get('/settings/telegram')->assertForbidden();
    }
}
