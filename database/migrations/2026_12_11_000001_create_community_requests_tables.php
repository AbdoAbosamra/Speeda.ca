<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Community Requests ("I need a plumber in Laval").
 *
 *  - community_requests               posted by anyone; public only once approved
 *  - community_request_replies        one per provider per request; public only once approved
 *  - community_request_notifications  ledger of "new request" emails, so the same
 *                                     person is never mailed twice about one request
 *  - community_email_suppressions     guests who asked for no more emails (hashed)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // Both become null when the request is anonymised.
            $table->string('author_name', 60)->nullable();
            $table->string('email')->nullable();
            $table->string('locale', 5)->default('en');
            $table->foreignId('category_id')->constrained();
            $table->foreignId('location_id')->constrained();
            $table->text('body');
            $table->string('slug', 160);
            // pending | approved | rejected | closed
            $table->string('status', 12)->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('customer_notified_at')->nullable();
            $table->timestamp('first_reply_at')->nullable();
            $table->timestamp('closes_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            // customer | auto
            $table->string('closed_by', 12)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
            $table->index(['category_id', 'location_id', 'status']);
        });

        Schema::create('community_request_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('community_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_provider_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            // pending | approved | rejected
            $table->string('status', 12)->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('customer_notified_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['community_request_id', 'service_provider_id'], 'community_reply_unique');
            $table->index(['status', 'created_at']);
        });

        Schema::create('community_request_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('community_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // pending | sending | sent | failed
            $table->string('status', 12)->default('pending');
            $table->text('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['community_request_id', 'user_id'], 'community_notification_unique');
        });

        Schema::create('community_email_suppressions', function (Blueprint $table) {
            $table->id();
            $table->char('email_hash', 64)->unique();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_email_suppressions');
        Schema::dropIfExists('community_request_notifications');
        Schema::dropIfExists('community_request_replies');
        Schema::dropIfExists('community_requests');
    }
};
