<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_events', function (Blueprint $table): void {
            $table->foreignId('payment_id')->nullable()->constrained();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->string('status')->nullable();
            $table->text('note')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payment_events', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('payment_id');
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['status', 'note']);
        });
    }
};
