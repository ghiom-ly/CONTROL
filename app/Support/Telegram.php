<?php

namespace App\Support;

use App\Alerts\AlertEngine;
use App\Enums\AlertLevel;
use App\Models\Alert;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * إشعارات تيليجرام: بوت واحد (مفتاحه مشفّر في الإعدادات)، وكل مسؤول يربط محادثته بكود /start.
 * الإرسال ما يعطّلش التنبيهات أبداً: أي خطأ يتسجّل في السجل بس.
 */
class Telegram
{
    public const LEVELS = ['critical' => 4, 'important' => 3, 'warning' => 2, 'info' => 1];

    public static function token(): ?string
    {
        $raw = SystemSetting::get('telegram_bot_token');
        if (! $raw) {
            return null;
        }
        try {
            return Crypt::decryptString($raw);
        } catch (\Throwable) {
            return null;
        }
    }

    public static function saveToken(?string $token, ?string $username): void
    {
        foreach (['telegram_bot_token' => $token ? Crypt::encryptString($token) : null, 'telegram_bot_username' => $username] as $k => $v) {
            SystemSetting::where('key', $k)->first()?->update(['value' => $v]);
        }
    }

    public static function configured(): bool
    {
        return self::token() !== null;
    }

    /** @return array|null نتيجة Telegram (result) أو null لو فشل */
    public static function call(string $method, array $params = [], ?string $token = null): ?array
    {
        $token ??= self::token();
        if (! $token) {
            return null;
        }
        try {
            $res = Http::timeout(8)->asJson()->post("https://api.telegram.org/bot{$token}/{$method}", $params);
            if ($res->successful() && $res->json('ok')) {
                return (array) ($res->json('result') ?? []);
            }
            Log::warning("Telegram {$method} failed: ".$res->status());
        } catch (\Throwable $e) {
            Log::warning("Telegram {$method} error: ".$e->getMessage());
        }

        return null;
    }

    public static function send(string $chatId, string $html): bool
    {
        return self::call('sendMessage', ['chat_id' => $chatId, 'text' => $html, 'parse_mode' => 'HTML', 'disable_web_page_preview' => true]) !== null;
    }

    /** رسالة واحدة لكل مسؤول مربوط تلخّص التنبيهات الجديدة من المستوى المطلوب وفوق */
    public static function alerts(array $alerts): void
    {
        if (! self::configured()) {
            return;
        }
        $min = self::LEVELS[SystemSetting::get('telegram_min_level', 'important')] ?? 3;
        $alerts = collect($alerts)->filter(fn (Alert $a) => (self::LEVELS[$a->level->value] ?? 0) >= $min)
            ->sortByDesc(fn (Alert $a) => self::LEVELS[$a->level->value])->values();
        if ($alerts->isEmpty()) {
            return;
        }

        $icon = fn (AlertLevel $l) => match ($l) { AlertLevel::Critical => '🔴', AlertLevel::Important => '🟠', AlertLevel::Warning => '🟡', default => '🔵' };
        $e = fn (?string $s) => htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $lines = ['<b>'.($alerts->count() === 1 ? 'تنبيه جديد' : $alerts->count().' تنبيهات جديدة').' — '.$e(SystemSetting::get('company_name', 'NOURS')).'</b>', ''];
        foreach ($alerts->take(10) as $a) {
            $lines[] = $icon($a->level).' <b>'.$e($a->level->label()).':</b> '.$e($a->title);
            if ($a->details) {
                $lines[] = $e(mb_strimwidth($a->details, 0, 180, '…'));
            }
            $lines[] = '';
        }
        if ($alerts->count() > 10) {
            $lines[] = 'و '.($alerts->count() - 10).' أخرى.';
        }
        $lines[] = route('alerts.index');
        $text = implode("\n", $lines);

        $chats = AlertEngine::recipients()->pluck('telegram_chat_id')->filter()->unique();
        foreach ($chats as $chat) {
            self::send((string) $chat, $text);
        }
    }

    /** يقرا رسائل /start الجديدة ويربط كل كود بمحادثته — يرجّع أسماء اللي انربطوا */
    public static function syncLinks(): array
    {
        $updates = self::call('getUpdates', ['allowed_updates' => ['message']]);
        if ($updates === null) {
            return [];
        }
        $linked = [];
        foreach ($updates as $u) {
            $text = trim((string) data_get($u, 'message.text'));
            $chat = data_get($u, 'message.chat.id');
            if (! $chat || ! preg_match('/^\/start\s+([A-Za-z0-9]{10,40})$/', $text, $m)) {
                continue;
            }
            $user = User::where('telegram_link_code', $m[1])->first();
            if ($user) {
                $user->forceFill(['telegram_chat_id' => (string) $chat, 'telegram_link_code' => null])->save();
                self::send((string) $chat, '✅ تم ربط تيليجرام بحساب <b>'.htmlspecialchars($user->name).'</b> في منظومة '.htmlspecialchars((string) SystemSetting::get('company_name', 'NOURS')).'. التنبيهات المهمة توصلك هنا.');
                $linked[] = $user->name;
            }
        }
        $last = collect($updates)->max('update_id');
        if ($last) {
            self::call('getUpdates', ['offset' => $last + 1, 'timeout' => 0]); // نعلّموا الرسائل كمقروءة
        }

        return $linked;
    }
}
