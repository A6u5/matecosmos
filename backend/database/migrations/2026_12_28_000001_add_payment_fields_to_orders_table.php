<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->uuid('uuid')->nullable()->unique()->after('id');
            $table->string('mp_preference_id')->nullable();
            $table->text('payment_url')->nullable();
            $table->unsignedBigInteger('mp_payment_id')->nullable();
            $table->string('payment_status')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['uuid']);
            $table->dropColumn(['uuid', 'mp_preference_id', 'payment_url', 'mp_payment_id', 'payment_status']);
        });
    }
};
