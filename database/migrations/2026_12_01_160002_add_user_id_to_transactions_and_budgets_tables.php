<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->foreignId('user_id')
                ->nullable()
                ->after('id')
                ->constrained()
                ->cascadeOnDelete();

            $table->index(['user_id', 'transaction_date']);
            $table->index(['user_id', 'type', 'transaction_date']);
        });

        Schema::table('budgets', function (Blueprint $table): void {
            $table->foreignId('user_id')
                ->nullable()
                ->after('id')
                ->constrained()
                ->cascadeOnDelete();

            $table->unique(['user_id', 'period_type']);
        });

        $defaultUserId = DB::table('users')
            ->where('role', 'user')
            ->orderBy('id')
            ->value('id')
            ?? DB::table('users')->orderBy('id')->value('id');

        if ($defaultUserId !== null) {
            DB::table('transactions')
                ->whereNull('user_id')
                ->update(['user_id' => $defaultUserId]);

            DB::table('budgets')
                ->whereNull('user_id')
                ->update(['user_id' => $defaultUserId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('budgets', function (Blueprint $table): void {
            $table->dropUnique(['user_id', 'period_type']);
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('transactions', function (Blueprint $table): void {
            $table->dropIndex(['user_id', 'transaction_date']);
            $table->dropIndex(['user_id', 'type', 'transaction_date']);
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
