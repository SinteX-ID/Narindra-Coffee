<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shifts', function (Blueprint $table): void {
            $table->string('closing_token')->nullable()->unique()->after('status');
            $table->unsignedBigInteger('cash_sales')->nullable()->after('closing_token');
            $table->unsignedBigInteger('qris_total')->nullable()->after('cash_sales');
            $table->unsignedBigInteger('transfer_total')->nullable()->after('qris_total');
        });
    }

    public function down(): void
    {
        Schema::table('shifts', function (Blueprint $table): void {
            $table->dropColumn([
                'closing_token',
                'cash_sales',
                'qris_total',
                'transfer_total',
            ]);
        });
    }
};
