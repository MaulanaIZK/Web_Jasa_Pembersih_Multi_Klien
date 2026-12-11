<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel support_tickets sebelumnya hanya berisi id + timestamps.
        Schema::table('support_tickets', function (Blueprint $table): void {
            if (! Schema::hasColumn('support_tickets', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->index();
            }
            if (! Schema::hasColumn('support_tickets', 'requester_role')) {
                $table->string('requester_role', 20)->default('customer');
            }
            if (! Schema::hasColumn('support_tickets', 'category')) {
                $table->string('category', 40)->default('lainnya');
            }
            if (! Schema::hasColumn('support_tickets', 'subject')) {
                $table->string('subject', 150)->default('');
            }
            if (! Schema::hasColumn('support_tickets', 'message')) {
                $table->text('message')->nullable();
            }
            if (! Schema::hasColumn('support_tickets', 'status')) {
                $table->string('status', 20)->default('open')->index();
            }
            if (! Schema::hasColumn('support_tickets', 'last_reply_at')) {
                $table->timestamp('last_reply_at')->nullable();
            }
            if (! Schema::hasColumn('support_tickets', 'closed_at')) {
                $table->timestamp('closed_at')->nullable();
            }
        });

        Schema::create('support_ticket_replies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('support_ticket_id')->constrained('support_tickets')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->index();
            $table->boolean('is_staff')->default(false);
            $table->text('body');
            $table->timestamps();

            $table->index(['support_ticket_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_ticket_replies');

        Schema::table('support_tickets', function (Blueprint $table): void {
            $table->dropColumn([
                'user_id', 'requester_role', 'category', 'subject',
                'message', 'status', 'last_reply_at', 'closed_at',
            ]);
        });
    }
};