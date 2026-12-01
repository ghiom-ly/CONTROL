<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** إشعارات التنبيهات على تيليجرام: محادثة كل مسؤول + إعدادات البوت (المفتاح مشفّر) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('telegram_chat_id', 32)->nullable();
            $t->string('telegram_link_code', 40)->nullable()->unique();
        });

        $now = now();
        DB::table('system_settings')->insertOrIgnore([
            ['key' => 'telegram_bot_token', 'value' => null, 'type' => 'string', 'group' => 'telegram',
                'label' => 'مفتاح بوت تيليجرام', 'description' => 'مشفّر', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'telegram_bot_username', 'value' => null, 'type' => 'string', 'group' => 'telegram',
                'label' => 'اسم البوت', 'description' => null, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'telegram_min_level', 'value' => 'important', 'type' => 'string', 'group' => 'telegram',
                'label' => 'أقل مستوى يوصل إشعار', 'description' => null, 'created_at' => $now, 'updated_at' => $now],
        ]);
        Cache::forget('system_settings.all');
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique(['telegram_link_code']);
            $t->dropColumn(['telegram_chat_id', 'telegram_link_code']);
        });
        DB::table('system_settings')->whereIn('key', ['telegram_bot_token', 'telegram_bot_username', 'telegram_min_level'])->delete();
        Cache::forget('system_settings.all');
    }
};
