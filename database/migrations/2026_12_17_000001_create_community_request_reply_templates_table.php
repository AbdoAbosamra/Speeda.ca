<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ready-made provider replies to community requests.
 *
 * Providers no longer write their own text: they pick one of these, which the
 * admin writes. Because nothing is free text any more, a reply is published
 * the moment it is sent — there is no review queue to clear.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_request_reply_templates', function (Blueprint $table) {
            $table->id();
            // One text per language the site speaks; the customer reads their own.
            $table->text('body_ar');
            $table->text('body_en');
            $table->text('body_fr')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->timestamps();
        });

        Schema::table('community_request_replies', function (Blueprint $table) {
            // Kept as a reference only: the body is copied, so editing or
            // deleting a template never rewrites a reply already sent.
            $table->foreignId('community_request_reply_template_id')
                ->nullable()
                ->after('service_provider_id')
                ->constrained('community_request_reply_templates', 'id', 'cr_reply_template_fk')
                ->nullOnDelete();
        });

        // Nothing waits for a decision any more: publish what was waiting and
        // record when each request got its first answer.
        DB::table('community_request_replies')
            ->where('status', 'pending')
            ->update(['status' => 'approved', 'reviewed_at' => now()]);

        DB::table('community_requests')
            ->whereNull('first_reply_at')
            ->whereIn('id', DB::table('community_request_replies')->where('status', 'approved')->select('community_request_id'))
            ->update(['first_reply_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('community_request_replies', function (Blueprint $table) {
            $table->dropConstrainedForeignId('community_request_reply_template_id');
        });

        Schema::dropIfExists('community_request_reply_templates');
    }
};
