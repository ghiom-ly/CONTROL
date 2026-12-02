<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** فرع شركة التوصيل اللي فيه الطرد — يختاره الموظف من صفحة الأكواد العالقة بعد ما يشوفه في صفحة الشحنة */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $t) {
            $t->foreignId('branch_id')->nullable()->after('store_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $t) {
            $t->dropConstrainedForeignId('branch_id');
        });
    }
};
