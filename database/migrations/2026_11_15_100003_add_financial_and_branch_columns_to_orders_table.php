<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->after('user_id')->constrained('branches')->nullOnDelete();
            $table->unsignedInteger('discount_amount')->default(0)->after('discount');
            $table->unsignedInteger('tax_amount')->default(0)->after('discount_amount');

            $table->index(['branch_id', 'placed_at']);
        });

        if (Schema::hasColumn('orders', 'discount')) {
            DB::table('orders')->update([
                'discount_amount' => DB::raw('discount'),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['branch_id']);
            $table->dropIndex(['branch_id', 'placed_at']);
            $table->dropColumn(['branch_id', 'discount_amount', 'tax_amount']);
        });
    }
};
