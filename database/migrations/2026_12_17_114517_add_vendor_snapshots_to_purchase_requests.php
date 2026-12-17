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
        Schema::table('purchase_requests', function (Blueprint $table) {
            $table->string('vendor_name')->nullable()->after('vendor_id');
            $table->string('vendor_code')->nullable()->after('vendor_name');
        });

        DB::table('purchase_requests')
            ->join('vendors', 'vendors.id', '=', 'purchase_requests.vendor_id')
            ->select('purchase_requests.id', 'vendors.name', 'vendors.vendor_code')
            ->orderBy('purchase_requests.id')
            ->chunk(200, function ($purchaseRequests): void {
                foreach ($purchaseRequests as $purchaseRequest) {
                    DB::table('purchase_requests')->where('id', $purchaseRequest->id)->update([
                        'vendor_name' => $purchaseRequest->name,
                        'vendor_code' => $purchaseRequest->vendor_code,
                    ]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchase_requests', function (Blueprint $table) {
            $table->dropColumn(['vendor_name', 'vendor_code']);
        });
    }
};
