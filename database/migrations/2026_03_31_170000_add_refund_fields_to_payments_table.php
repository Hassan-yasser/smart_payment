<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->enum('refund_status', ['not_requested', 'requested', 'approved', 'rejected', 'completed'])
                ->default('not_requested')
                ->after('status');
            $table->decimal('refund_amount', 12, 2)->default(0)->after('final_amount');
            $table->string('refund_reference')->nullable()->after('reference');
            $table->string('invoice_number')->nullable()->after('refund_reference');
            $table->text('refund_reason')->nullable()->after('invoice_number');
            $table->timestamp('refund_requested_at')->nullable()->after('refund_reason');
            $table->timestamp('refund_reviewed_at')->nullable()->after('refund_requested_at');
            $table->timestamp('refunded_at')->nullable()->after('refund_reviewed_at');
            $table->foreignId('refund_reviewed_by')->nullable()->after('refunded_at')->constrained('users')->nullOnDelete();
        });
    }

    
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('refund_reviewed_by');
            $table->dropColumn([
                'refund_status',
                'refund_amount',
                'refund_reference',
                'invoice_number',
                'refund_reason',
                'refund_requested_at',
                'refund_reviewed_at',
                'refunded_at',
            ]);
        });
    }
};
