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
        if (! Schema::hasTable('direct_purchases')) {
            Schema::create('direct_purchases', function (Blueprint $table) {
                $table->id();
                $table->string('purchase_number', 40)->unique();
                $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
                $table->foreignId('atk_item_id')->nullable()->constrained()->nullOnDelete();
                $table->string('item_name');
                $table->string('item_type', 20)->default('atk');
                $table->unsignedInteger('quantity')->default(1);
                $table->string('unit', 40)->nullable();
                $table->decimal('unit_price', 15, 2);
                $table->decimal('total_amount', 15, 2);
                $table->string('seller_name');
                $table->date('purchased_on');
                $table->string('evidence_path')->nullable();
                $table->text('note')->nullable();
                $table->timestamps();
                $table->index(['purchased_on', 'item_type']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('direct_purchases');
    }
};
