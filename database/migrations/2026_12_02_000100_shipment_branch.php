<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** فرع شركة التوصيل اللي فيه الطرد واسم المندوب ورقمه — يختاره الموظف من صفحة الأكواد العالقة بعد ما يشوفه في صفحة الشحنة */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $t) {
            $t->foreignId('branch_id')->nullable()->after('store_id')->constrained()->nullOnDelete();
            $t->string('courier_name', 100)->nullable()->after('branch_id');
            $t->string('courier_phone', 30)->nullable()->after('courier_name');
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $t) {
            $t->dropColumn(['courier_name', 'courier_phone']);
            $t->dropConstrainedForeignId('branch_id');
        });
    }
};
