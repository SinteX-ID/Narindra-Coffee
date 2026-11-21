<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cashier_id')->constrained('users');
            $table->date('business_date');
            $table->timestamp('opened_at');
            $table->unsignedBigInteger('opening_cash');
            $table->timestamp('closed_at')->nullable();
            $table->unsignedBigInteger('expected_cash')->nullable();
            $table->unsignedBigInteger('counted_cash')->nullable();
            $table->bigInteger('variance')->nullable();
            $table->text('variance_note')->nullable();
            $table->string('status', 20)->default('open');
            $table->timestamps();

            $table->index(['cashier_id', 'status']);
            $table->index('business_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shifts');
    }
};
