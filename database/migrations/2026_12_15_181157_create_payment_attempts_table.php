<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('payment_attempts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                ->constrained()
                ->restrictOnDelete();

            $table->uuid('attempt_key')->unique();

            $table->string('fib_payment_id')
                ->nullable()
                ->unique();

            $table->string('status')
                ->default('CREATING');

            $table->string('readable_code')->nullable();
            $table->text('qr_code')->nullable();
            $table->text('personal_app_link')->nullable();

            $table->timestamp('expires_at')->nullable();
            $table->timestamp('verified_at')->nullable();

            $table->timestamps();

            $table->index(['order_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_attempts');
    }
};
