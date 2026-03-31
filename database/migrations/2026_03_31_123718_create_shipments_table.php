<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('destination_address', 500);
            $table->decimal('weight', 10, 2)->default(0);
            $table->decimal('cost', 12, 2);
            $table->enum('status', ['pending', 'processing', 'in_transit', 'delivered', 'cancelled'])->default('pending');
            $table->string('tracking_number')->unique();
            $table->date('estimated_delivery_date')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('shipments'); }
};
