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
        Schema::table('purchase_requests', function (Blueprint $table) {
            $table->dropForeign(['need_request_id']);
            $table->unsignedBigInteger('need_request_id')->nullable()->change();
            $table->foreign('need_request_id')->references('id')->on('need_requests')->restrictOnDelete();
            $table->text('request_reason')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchase_requests', function (Blueprint $table) {
            $table->dropForeign(['need_request_id']);
            $table->unsignedBigInteger('need_request_id')->nullable(false)->change();
            $table->foreign('need_request_id')->references('id')->on('need_requests')->restrictOnDelete();
            $table->dropColumn('request_reason');
        });
    }
};
