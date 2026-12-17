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
        if (! Schema::hasColumn('atk_items', 'item_type')) {
            Schema::table('atk_items', function (Blueprint $table): void {
                $table->string('item_type', 20)->default('atk');
            });
        }

        DB::table('atk_items')
            ->whereNull('item_type')
            ->orWhere('item_type', '')
            ->update(['item_type' => 'atk']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Keep this compatibility column because older schemas may already include it.
    }
};
