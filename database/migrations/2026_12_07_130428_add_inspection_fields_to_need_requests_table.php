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
        Schema::table('need_requests', function (Blueprint $table) {
            $table->foreignId('inspected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('inspected_at')->nullable();
            $table->text('inspection_note')->nullable();
            $table->string('inspection_status')->default('pending');
            $table->string('procurement_status')->default('not_started');
            $table->foreignId('procurement_submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('procurement_submitted_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('need_requests', function (Blueprint $table) {
            //
        });
    }
};
