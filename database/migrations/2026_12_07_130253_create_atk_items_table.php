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
        Schema::create('atk_items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 160);
            $table->string('category', 100);
            $table->string('unit', 40);
            $table->string('item_type', 20)->default('atk');
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('minimum_stock')->default(0);
            $table->string('location')->nullable();
            $table->string('status')->default('active');
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['category', 'status']);
        });
        DB::table('atk_items')->insert([
            ['code' => 'ATK-001', 'name' => 'Kertas A4 80 gsm', 'category' => 'Kertas', 'unit' => 'Rim', 'stock' => 24, 'minimum_stock' => 5, 'status' => 'active', 'description' => 'Kertas A4 putih 80 gsm.', 'created_by' => null, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'ATK-002', 'name' => 'Pulpen Hitam', 'category' => 'Alat Tulis', 'unit' => 'Buah', 'stock' => 120, 'minimum_stock' => 20, 'status' => 'active', 'description' => 'Pulpen tinta hitam.', 'created_by' => null, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'ATK-003', 'name' => 'Map Dokumen', 'category' => 'Perlengkapan Arsip', 'unit' => 'Buah', 'stock' => 45, 'minimum_stock' => 10, 'status' => 'active', 'description' => 'Map untuk penyimpanan dokumen.', 'created_by' => null, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'ATK-004', 'name' => 'Amplop Cokelat A4', 'category' => 'Perlengkapan Administrasi', 'unit' => 'Pak', 'stock' => 0, 'minimum_stock' => 5, 'status' => 'inactive', 'description' => 'Amplop dokumen ukuran A4.', 'created_by' => null, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('atk_items');
    }
};
