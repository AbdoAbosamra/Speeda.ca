<?php

namespace Tests\Feature\Admin;

use App\Models\AdminLog;
use App\Models\CommunityRequest;
use App\Models\CommunityRequestReply;
use App\Models\CommunityRequestReplyTemplate;
use App\Models\ServiceProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminCommunityRequestTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($this->admin);
    }

    private function decide(CommunityRequest $item, string $decision, ?string $reason = null)
    {
        return $this->patch(route('admin.requests.decide', $item), ['decision' => $decision, 'reason' => $reason]);
    }

    public function test_the_screens_are_for_admins_only(): void
    {
        $item = CommunityRequest::factory()->create(['body' => 'A very leaky kitchen sink here.', 'email' => 'sara@example.com']);
        $reply = CommunityRequestReply::factory()->create([
            'service_provider_id' => ServiceProvider::factory()->create(['user_id' => User::factory()->create(['role' => 'service_provider'])->id])->id,
        ]);

        $this->get(route('admin.requests.index'))->assertOk()->assertSee('A very leaky kitchen sink here.')->assertSee('sara@example.com');
        $this->get(route('admin.requests.show', $item))->assertOk()->assertSee('Approve');
        $this->get(route('admin.requests.show', $reply->communityRequest))->assertOk()->assertSee('Email them');
        $this->get(route('admin.requests.templates.index'))->assertOk()->assertSee('Reply templates');
        $this->get(route('admin.requests.index', ['status' => ['x']]))->assertOk();
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Community requests awaiting approval')
            ->assertDontSee('Request replies awaiting approval');

        $this->actingAs(User::factory()->client()->create());
        $this->get(route('admin.requests.index'))->assertForbidden();
        $this->get(route('admin.requests.templates.index'))->assertForbidden();
        $this->decide($item, 'approved')->assertForbidden();
        $this->assertSame('pending', $item->fresh()->status);
    }

    public function test_admin_manages_the_ready_made_replies(): void
    {
        $this->post(route('admin.requests.templates.store'), [
            'body_ar' => 'أنا متاح لهذا العمل هذا الأسبوع.',
            'body_en' => 'I am available for this job this week.',
            'body_fr' => 'Je suis disponible pour ce travail cette semaine.',
            'sort_order' => 3,
            'is_active' => 1,
        ])->assertRedirect(route('admin.requests.templates.index'));

        $template = CommunityRequestReplyTemplate::sole();
        $this->assertSame(['I am available for this job this week.', true, 3], [$template->body_en, $template->is_active, $template->sort_order]);
        $this->get(route('admin.requests.templates.index'))
            ->assertOk()
            ->assertSee('I am available for this job this week.')
            ->assertSee($template->body_ar);

        $this->patch(route('admin.requests.templates.update', $template), [
            'body_ar' => 'أنا متاح لهذا العمل هذا الأسبوع.',
            'body_en' => 'I am available for this job next week.',
            'body_fr' => '',
            'sort_order' => 1,
            'is_active' => 1,
        ])->assertSessionHasNoErrors();
        $template->refresh();
        $this->assertSame(['I am available for this job next week.', null, 1], [$template->body_en, $template->body_fr, $template->sort_order]);

        $this->patch(route('admin.requests.templates.toggle', $template))->assertRedirect();
        $this->assertFalse($template->fresh()->is_active);

        $this->delete(route('admin.requests.templates.destroy', $template))->assertRedirect();
        $this->assertSame(0, CommunityRequestReplyTemplate::count());
        $this->assertGreaterThan(0, AdminLog::where('action', 'create')->count());
    }

    public function test_a_template_needs_arabic_and_english_text(): void
    {
        $this->post(route('admin.requests.templates.store'), [
            'body_ar' => '',
            'body_en' => 'short',
        ])->assertSessionHasErrors(['body_ar', 'body_en']);
        $this->assertSame(0, CommunityRequestReplyTemplate::count());
    }

    public function test_deleting_a_template_leaves_sent_replies_untouched(): void
    {
        $template = CommunityRequestReplyTemplate::factory()->create(['body_en' => 'I can come tomorrow morning.']);
        $reply = CommunityRequestReply::factory()->approved()->create([
            'body' => 'I can come tomorrow morning.',
            'community_request_reply_template_id' => $template->id,
            'service_provider_id' => ServiceProvider::factory()->create(['user_id' => User::factory()->create(['role' => 'service_provider'])->id])->id,
        ]);

        $this->delete(route('admin.requests.templates.destroy', $template));

        $reply->refresh();
        $this->assertNull($reply->community_request_reply_template_id);
        $this->assertSame('I can come tomorrow morning.', $reply->body);
    }

    public function test_an_admin_can_still_delete_an_offending_reply(): void
    {
        $reply = CommunityRequestReply::factory()->approved()->create([
            'service_provider_id' => ServiceProvider::factory()->create(['user_id' => User::factory()->create(['role' => 'service_provider'])->id])->id,
        ]);

        $this->delete(route('admin.requests.replies.destroy', $reply))->assertRedirect();
        $this->assertSoftDeleted($reply);
    }

    public function test_approving_opens_the_request_for_thirty_days_and_emails_nobody(): void
    {
        $item = CommunityRequest::factory()->create(['email' => 'secret@example.com']);

        $this->decide($item, 'approved')->assertSessionHasNoErrors();

        $item->refresh();
        $this->assertSame(['approved', $this->admin->id], [$item->status, $item->reviewed_by]);
        $this->assertEqualsWithDelta(now()->addDays(30)->timestamp, $item->closes_at->timestamp, 5);
        Mail::assertNothingOutgoing();

        $this->delete(route('admin.requests.destroy', $item));
        $this->assertSoftDeleted($item);
        $this->assertStringNotContainsString('secret@example.com', AdminLog::all()->toJson());
    }

    public function test_rejecting_needs_a_reason_and_can_be_undone(): void
    {
        $item = CommunityRequest::factory()->create();

        $this->decide($item, 'rejected')->assertSessionHasErrors('reason');
        $this->decide($item, 'rejected', 'Please say which city.')->assertSessionHasNoErrors();
        $this->assertSame(['rejected', 'Please say which city.'], [$item->fresh()->status, $item->fresh()->rejection_reason]);

        $this->decide($item, 'approved');
        $this->assertSame(['approved', null], [$item->fresh()->status, $item->fresh()->rejection_reason]);
    }

    public function test_a_closed_request_stays_closed(): void
    {
        $item = CommunityRequest::factory()->closed()->create();

        $this->decide($item, 'approved');
        $this->decide($item, 'rejected', 'Too late.');
        $this->assertSame('closed', $item->fresh()->status);
    }

    public function test_bulk_approve_and_delete(): void
    {
        $pending = CommunityRequest::factory()->count(2)->create();
        $closed = CommunityRequest::factory()->closed()->create();

        $this->post(route('admin.requests.bulk'), ['bulk_action' => 'approve', 'ids' => [...$pending->modelKeys(), $closed->id]]);
        $this->assertSame(2, CommunityRequest::where('status', 'approved')->count());
        $this->assertSame('closed', $closed->fresh()->status);

        $this->post(route('admin.requests.bulk'), ['bulk_action' => 'reject', 'ids' => $pending->modelKeys()])->assertSessionHasErrors('bulk_action');
    }

    public function test_deleting_keeps_no_personal_details_in_the_log(): void
    {
        $item = CommunityRequest::factory()->create(['author_name' => 'Sara Nasser', 'body' => 'Call me on 613-555-0123 about my sink.']);
        $this->delete(route('admin.requests.destroy', $item));

        $log = json_encode(AdminLog::latest('id')->first()->toArray());
        $this->assertStringNotContainsString('Nasser', $log);
        $this->assertStringNotContainsString('555', $log);
    }

    public function test_a_city_with_requests_is_not_deleted(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public')->put('locations/city.jpg', 'x');
        $city = \App\Models\Location::factory()->create(['is_active' => false, 'image' => 'locations/city.jpg']);
        CommunityRequest::factory()->create(['location_id' => $city->id])->delete();

        $this->delete(route('admin.locations.delete', $city));
        $this->assertNotNull($city->fresh());
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists('locations/city.jpg');
    }

    public function test_the_dashboard_counts_requests_replies_and_shares(): void
    {
        $busy = CommunityRequest::factory()->approved()->create();
        $quiet = CommunityRequest::factory()->create(['created_at' => now()->subDays(45)]);
        $deleted = CommunityRequest::factory()->approved()->create();
        $provider = fn () => ServiceProvider::factory()->create(['user_id' => User::factory()->create(['role' => 'service_provider'])->id])->id;
        foreach ([$busy, $busy, $deleted] as $item) {
            CommunityRequestReply::factory()->approved()->create(['community_request_id' => $item->id, 'service_provider_id' => $provider()]);
        }
        foreach ([[$busy, 'whatsapp', 1], [$busy, 'whatsapp', 40], [$busy, 'copy', 1], [$deleted, 'copy', 1]] as [$item, $channel, $days]) {
            $item->shares()->create(['channel' => $channel, 'created_at' => now()->subDays($days)]);
        }
        $deleted->delete();

        $stats = app(\App\Services\Admin\AdminDashboardService::class)->requestMetrics();

        $this->assertSame([2, 1, 1, 1], [$stats['requests']['total'], $stats['requests']['new_30'], $stats['requests']['by_status']['approved'], $stats['requests']['by_status']['pending']]);
        $this->assertSame([2, 2, 2, 1], [$stats['replies']['total'], $stats['replies']['new_30'], $stats['replies']['providers'], $stats['replies']['answered']]);
        $this->assertSame([3, 2, 2, 1], [$stats['shares']['total'], $stats['shares']['new_30'], $stats['shares']['whatsapp'], $stats['shares']['copy']]);
        $this->assertSame([$busy->id, $quiet->id], $stats['top']->pluck('id')->all());
        $this->assertSame([2, 2, 1], [$stats['top'][0]->replies_count, $stats['top'][0]->whatsapp_shares_count, $stats['top'][0]->copy_shares_count]);

        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Requests, replies and shares')->assertSee(route('admin.requests.show', $busy));
        $this->get(route('admin.requests.index', ['status' => 'approved']))->assertOk()->assertSee('3 shares');
        $this->get(route('admin.requests.show', $busy))->assertOk()->assertSee('2 on WhatsApp');
    }
}
