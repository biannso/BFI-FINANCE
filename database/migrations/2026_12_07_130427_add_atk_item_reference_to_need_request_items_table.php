<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('need_request_items', function (Blueprint $table) {
            $table->foreignId('atk_item_id')->nullable()->after('need_request_id')->constrained('atk_items')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('need_request_items', function (Blueprint $table) {
            //
        });
    }
};
