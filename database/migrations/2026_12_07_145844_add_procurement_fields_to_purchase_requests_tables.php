<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_requests', function (Blueprint $table): void {
            if (! Schema::hasColumn('purchase_requests', 'procurement_number')) {
                $table->string('procurement_number', 40)->nullable()->unique();
            }
            if (! Schema::hasColumn('purchase_requests', 'vendor_id')) {
                $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            }
            if (! Schema::hasColumn('purchase_requests', 'total_amount')) {
                $table->decimal('total_amount', 15, 2)->default(0);
            }
            if (! Schema::hasColumn('purchase_requests', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('purchase_requests', 'approved_at')) {
                $table->timestamp('approved_at')->nullable();
            }
            if (! Schema::hasColumn('purchase_requests', 'forwarded_at')) {
                $table->timestamp('forwarded_at')->nullable();
            }
            if (! Schema::hasColumn('purchase_requests', 'decision_note')) {
                $table->text('decision_note')->nullable();
            }
            if (! Schema::hasColumn('purchase_requests', 'submitted_at')) {
                $table->timestamp('submitted_at')->nullable();
            }
        });

        if (DB::getDriverName() === 'sqlite') {
            $exists = DB::selectOne("SELECT name FROM sqlite_master WHERE type = 'index' AND name = ?", ['purchase_requests_status_created_at_index']);
            if ($exists === null) {
                Schema::table('purchase_requests', function (Blueprint $table): void {
                    $table->index(['status', 'created_at']);
                });
            }
        } else {
            Schema::table('purchase_requests', function (Blueprint $table): void {
                $table->index(['status', 'created_at']);
            });
        }

        Schema::table('purchase_request_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('purchase_request_items', 'need_request_item_id')) {
                $table->foreignId('need_request_item_id')->nullable()->constrained()->nullOnDelete();
            }
            if (! Schema::hasColumn('purchase_request_items', 'unit_price')) {
                $table->decimal('unit_price', 15, 2)->default(0);
            }
            if (! Schema::hasColumn('purchase_request_items', 'subtotal')) {
                $table->decimal('subtotal', 15, 2)->default(0);
            }
        });
    }

    public function down(): void
    {
        Schema::table('purchase_request_items', function (Blueprint $table): void {
            if (Schema::hasColumn('purchase_request_items', 'need_request_item_id')) {
                $table->dropConstrainedForeignId('need_request_item_id');
            }
            $table->dropColumn(array_values(array_filter(['unit_price', 'subtotal'], fn (string $column): bool => Schema::hasColumn('purchase_request_items', $column))));
        });

        Schema::table('purchase_requests', function (Blueprint $table): void {
            if (Schema::hasColumn('purchase_requests', 'vendor_id')) {
                $table->dropConstrainedForeignId('vendor_id');
            }
            if (Schema::hasColumn('purchase_requests', 'approved_by')) {
                $table->dropConstrainedForeignId('approved_by');
            }
            $columns = ['procurement_number', 'total_amount', 'approved_at', 'forwarded_at', 'decision_note', 'submitted_at'];
            $table->dropColumn(array_values(array_filter($columns, fn (string $column): bool => Schema::hasColumn('purchase_requests', $column))));
        });
    }
};
