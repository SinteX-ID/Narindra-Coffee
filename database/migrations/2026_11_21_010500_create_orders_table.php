<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shift_id')->constrained();
            $table->date('business_date');
            $table->string('order_no')->nullable();
            $table->string('order_type', 20);
            $table->string('table_label')->nullable();
            $table->string('customer_name')->nullable();
            $table->text('note')->nullable();
            $table->string('status', 30)->default('menunggu_bayar');
            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('total');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('done_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users');
            $table->string('cancel_reason')->nullable();
            $table->string('client_token')->unique();
            $table->timestamps();

            $table->unique(['business_date', 'order_no']);
            $table->index(['status', 'queued_at']);
            $table->index('shift_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
