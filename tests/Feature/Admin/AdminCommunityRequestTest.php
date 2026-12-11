<?php

namespace Tests\Feature\Admin;

use App\Models\AdminLog;
use App\Models\AdminNotification;
use App\Models\CommunityRequest;
use App\Models\CommunityRequestReply;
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

    private function reply(array $attributes = []): CommunityRequestReply
    {
        return CommunityRequestReply::factory()->create($attributes + [
            'service_provider_id' => ServiceProvider::factory()->create(['user_id' => User::factory()->create(['role' => 'service_provider'])->id])->id,
        ]);
    }

    public function test_the_screens_are_for_admins_only(): void
    {
        $item = CommunityRequest::factory()->create(['body' => 'A very leaky kitchen sink here.', 'email' => 'sara@example.com']);
        $reply = $this->reply();

        $this->get(route('admin.requests.index'))->assertOk()->assertSee('A very leaky kitchen sink here.')->assertSee('sara@example.com');
        $this->get(route('admin.requests.show', $item))->assertOk()->assertSee('Approve');
        $this->get(route('admin.requests.show', $reply->communityRequest))->assertOk()->assertSee('Email them');
        $this->get(route('admin.requests.replies'))->assertOk()->assertSee($reply->body);
        $this->get(route('admin.requests.index', ['status' => ['x']]))->assertOk();
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Community requests awaiting approval');

        $this->actingAs(User::factory()->client()->create());
        $this->get(route('admin.requests.index'))->assertForbidden();
        $this->decide($item, 'approved')->assertForbidden();
        $this->assertSame('pending', $item->fresh()->status);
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

    public function test_approving_a_reply_publishes_it_and_rings_the_providers_bell(): void
    {
        $reply = $this->reply();
        $item = $reply->communityRequest;

        $this->patch(route('admin.requests.replies.decide', $reply), ['decision' => 'approved']);

        $this->assertSame('approved', $reply->fresh()->status);
        $first = $item->fresh()->first_reply_at;
        $this->assertNotNull($first);
        $bell = AdminNotification::sole();
        $this->assertSame([$reply->service_provider_id], $bell->targetServiceProviders->modelKeys());
        $this->assertNotSame($bell->title_ar, $bell->title_en);

        $this->travel(1)->days();
        $this->patch(route('admin.requests.replies.decide', $this->reply(['community_request_id' => $item->id])), ['decision' => 'approved']);
        $this->assertEquals($first, $item->fresh()->first_reply_at, 'only the first reply counts');
        Mail::assertNothingOutgoing();
    }

    public function test_rejecting_a_reply_tells_the_provider_why(): void
    {
        $reply = $this->reply();

        $this->patch(route('admin.requests.replies.decide', $reply), ['decision' => 'rejected'])->assertSessionHasErrors('reason');
        $this->patch(route('admin.requests.replies.decide', $reply), ['decision' => 'rejected', 'reason' => 'Off topic.']);

        $this->assertSame('rejected', $reply->fresh()->status);
        $this->assertStringContainsString('Off topic.', AdminNotification::sole()->message_fr);
        $this->assertNull($reply->communityRequest->fresh()->first_reply_at);
    }

    public function test_bulk_approve_and_delete(): void
    {
        $pending = CommunityRequest::factory()->count(2)->create();
        $closed = CommunityRequest::factory()->closed()->create();

        $this->post(route('admin.requests.bulk'), ['bulk_action' => 'approve', 'ids' => [...$pending->modelKeys(), $closed->id]]);
        $this->assertSame(2, CommunityRequest::where('status', 'approved')->count());
        $this->assertSame('closed', $closed->fresh()->status);

        $reply = $this->reply();
        $this->post(route('admin.requests.replies.bulk'), ['bulk_action' => 'approve', 'ids' => [$reply->id]]);
        $this->assertSame('approved', $reply->fresh()->status);
        $this->post(route('admin.requests.replies.bulk'), ['bulk_action' => 'delete', 'ids' => [$reply->id]]);
        $this->assertSoftDeleted($reply);

        $this->post(route('admin.requests.bulk'), ['bulk_action' => 'reject', 'ids' => $pending->modelKeys()])->assertSessionHasErrors('bulk_action');
    }

    public function test_a_reply_edited_after_the_page_opened_must_be_read_again(): void
    {
        $opened = now()->timestamp;
        $reply = $this->reply();
        $this->travel(5)->seconds();
        $reply->update(['body' => 'Something the admin has not read.']);

        $this->patch(route('admin.requests.replies.decide', $reply), ['decision' => 'approved', 'seen_at' => $opened]);
        $this->assertSame('pending', $reply->fresh()->status);

        $this->post(route('admin.requests.replies.bulk'), ['bulk_action' => 'approve', 'ids' => [$reply->id], 'seen_at' => $opened]);
        $this->assertSame('pending', $reply->fresh()->status);

        $this->get(route('admin.requests.replies'))->assertSee('name="seen_at"', false);
        $this->patch(route('admin.requests.replies.decide', $reply), ['decision' => 'approved', 'seen_at' => now()->timestamp]);
        $this->assertSame('approved', $reply->fresh()->status);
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
}
