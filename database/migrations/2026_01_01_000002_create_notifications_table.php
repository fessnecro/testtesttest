<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('batch_id')->nullable()->constrained('notification_batches')->nullOnDelete();
            $table->string('subscriber_id', 128)->index();
            $table->string('recipient', 320);
            $table->string('channel', 16);
            $table->string('priority', 32);
            $table->string('status', 16)->default('queued');
            $table->jsonb('payload');
            $table->unsignedInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->string('provider_message_id', 128)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('dropped_at')->nullable();
            $table->timestamps();

            $table->index(['subscriber_id', 'status']);
            $table->index(['status', 'priority']);
            $table->index(['provider_message_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
