<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->index('action', 'audit_logs_action_index');
            $table->index('user_id', 'audit_logs_user_id_index');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->index('created_by', 'orders_created_by_index');
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->dropIndex('audit_logs_action_index');
            $table->dropIndex('audit_logs_user_id_index');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex('orders_created_by_index');
        });
    }
};
