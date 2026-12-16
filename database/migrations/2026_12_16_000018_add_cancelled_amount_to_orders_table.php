<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Value of the seats cancelled one by one from an order. It is subtracted from the
     * order's ticket total: the amount still due on a pending order, the refund on a paid one.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('cancelled_amount', 10, 2)->default(0)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('cancelled_amount');
        });
    }
};
