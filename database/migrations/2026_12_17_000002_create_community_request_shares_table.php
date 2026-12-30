<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** One row per press of a request's share buttons. No IP, no account: a salted session hash only. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_request_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('community_request_id')->constrained()->cascadeOnDelete();
            // whatsapp | copy
            $table->string('channel', 12);
            $table->string('session_hash', 64)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['community_request_id', 'channel']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_request_shares');
    }
};
