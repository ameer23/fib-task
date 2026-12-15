<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('payouts', function (Blueprint $table) {
            $table->id();
            $table->uuid('reference')->unique();
            $table->string('fib_payout_id')->nullable()->unique();
            $table->string('target_iban', 34);
            $table->unsignedBigInteger('amount');
            $table->string('currency', 3)->default('IQD');
            $table->string('description', 255);
            $table->string('status')->default('REVIEW');
            $table->timestamp('authorized_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payouts');
    }
};
