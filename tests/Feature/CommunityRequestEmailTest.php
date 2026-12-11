<?php

namespace Tests\Feature;

use App\Jobs\SendCommunityRequestEmail;
use App\Mail\CommunityRequestMail;
use App\Models\Category;
use App\Models\CommunityRequest;
use App\Models\CommunityRequestNotification;
use App\Models\CommunityRequestReply;
use App\Models\Location;
use App\Models\ServiceProvider;
use App\Models\User;
use App\Services\CommunityRequestReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CommunityRequestEmailTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;
    private Location $city;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->category = Category::factory()->create();
        $this->city = Location::factory()->montreal()->create();
        $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => true]));
    }

    private function item(array $attributes = []): CommunityRequest
    {
        return CommunityRequest::factory()->approved()->create($attributes + [
            'category_id' => $this->category->id, 'location_id' => $this->city->id, 'email' => 'sara@example.com',
        ]);
    }

    private function provider(array $attributes = []): ServiceProvider
    {
        return ServiceProvider::factory()->create($attributes + [
            'user_id' => User::factory()->create(['role' => 'service_provider', 'is_active' => true])->id,
            'category_id' => $this->category->id, 'location_id' => $this->city->id,
        ]);
    }

    private function reply(CommunityRequest $item, array $attributes = []): CommunityRequestReply
    {
        return CommunityRequestReply::factory()->approved()->create($attributes + [
            'community_request_id' => $item->id, 'service_provider_id' => $this->provider()->id,
        ]);
    }

    private function press(CommunityRequest $item, string $email, ?string $audience = null)
    {
        return $this->post(route('admin.requests.email', $item), array_filter(['email' => $email, 'audience' => $audience]));
    }

    public function test_the_decision_is_emailed_once_in_the_customers_language(): void
    {
        $item = $this->item(['locale' => 'ar']);

        $this->press($item, 'decision');
        $this->press($item, 'decision');

        Mail::assertSentCount(1);
        Mail::assertSent(CommunityRequestMail::class, function (CommunityRequestMail $mail) use ($item) {
            $html = $mail->render();

            return $mail->hasTo('sara@example.com') && $mail->locale === 'ar'
                && str_contains($html, 'dir="rtl"')
                && str_contains(html_entity_decode($html), "/requests/{$item->id}-{$item->slug}/manage?expires=");
        });
        $this->assertNotNull($item->fresh()->customer_notified_at);
    }

    public function test_a_rejection_carries_its_reason_and_no_manage_link(): void
    {
        $item = $this->item(['status' => 'rejected', 'rejection_reason' => 'Please <b>add</b> a city.']);

        $this->press($item, 'decision');

        Mail::assertSent(CommunityRequestMail::class, fn ($mail) => str_contains($mail->render(), 'Please &lt;b&gt;add&lt;/b&gt; a city.')
            && ! str_contains($mail->render(), '/manage'));
    }

    public function test_nothing_is_sent_about_a_request_still_waiting(): void
    {
        $item = $this->item(['status' => 'pending']);

        $this->press($item, 'decision');
        $this->press($item, 'replies');
        Mail::assertNothingOutgoing();
    }

    public function test_replies_go_out_together_and_never_twice(): void
    {
        $item = $this->item();
        $this->reply($item, ['body' => 'First approved answer.']);
        $this->reply($item, ['body' => 'Second approved answer.']);
        $this->reply($item, ['body' => 'Still waiting answer.', 'status' => 'pending']);

        $this->press($item, 'replies');
        $this->press($item, 'replies');

        Mail::assertSentCount(1);
        Mail::assertSent(CommunityRequestMail::class, function ($mail) {
            $html = $mail->render();

            return str_contains($html, 'First approved answer.') && str_contains($html, 'Second approved answer.')
                && ! str_contains($html, 'Still waiting answer.');
        });

        $this->reply($item, ['body' => 'A third one.']);
        $this->press($item, 'replies');
        Mail::assertSentCount(2);
    }

    public function test_a_failed_send_can_be_tried_again(): void
    {
        $item = $this->item();
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('smtp down'));

        $this->assertSame(CommunityRequestReview::FAILED, app(CommunityRequestReview::class)->notifyDecision($item));
        $this->assertNull($item->fresh()->customer_notified_at);
    }

    public function test_a_customer_can_unsubscribe_with_one_click(): void
    {
        $item = $this->item();
        $this->press($item, 'decision');
        $url = Mail::sent(CommunityRequestMail::class)->first()->unsubscribeUrl;

        $this->get(strtok($url, '?'))->assertForbidden();
        $this->get($url)->assertOk();
        $this->assertDatabaseCount('community_email_suppressions', 0);
        $this->post($url)->assertOk();
        $this->post($url)->assertOk();
        $this->assertDatabaseCount('community_email_suppressions', 1);

        $this->reply($item);
        $this->press($item, 'replies');
        Mail::assertSentCount(1);
    }

    public function test_an_account_that_opted_out_is_not_emailed(): void
    {
        $user = User::factory()->client()->create(['email_opt_out_at' => now()]);
        $this->press($this->item(['user_id' => $user->id, 'email' => $user->email]), 'decision');
        $this->press($this->item(['email' => $user->email]), 'decision');

        Mail::assertNothingOutgoing();
    }

    public function test_the_right_providers_are_invited_and_only_once(): void
    {
        Queue::fake();
        $item = $this->item();
        $match = $this->provider();
        $this->provider(['category_id' => Category::factory()->create()->id]);
        $optedOut = $this->provider();
        $optedOut->user->update(['email_opt_out_at' => now()]);
        $this->reply($item);

        $review = app(CommunityRequestReview::class);
        $this->assertSame([$match->id], $review->audienceQuery($item, 'matching')->pluck('id')->all());
        $this->assertSame(2, $review->audienceQuery($item, 'all')->count());

        $this->press($item, 'providers', 'matching');
        $this->press($item, 'providers', 'matching');
        Queue::assertPushed(SendCommunityRequestEmail::class, 1);
        $this->press($item, 'providers', 'all');
        Queue::assertPushed(SendCommunityRequestEmail::class, 2);
        $this->press($item, 'providers', 'everyone')->assertSessionHasErrors('audience');
    }

    public function test_a_closed_request_invites_nobody(): void
    {
        Queue::fake();
        $this->provider();
        $this->press($this->item(['closes_at' => now()->subDay()]), 'providers', 'all');
        Queue::assertNothingPushed();
    }

    public function test_the_invitation_email_hides_contacts_and_links_in_the_customers_text(): void
    {
        $item = $this->item(['body' => 'Call 613-555-0777 or open https://evil.example.com/login please now.']);
        $provider = $this->provider(['languages' => ['French']]);
        $row = CommunityRequestNotification::create(['community_request_id' => $item->id, 'user_id' => $provider->user_id]);

        (new SendCommunityRequestEmail($row->id))->handle();
        (new SendCommunityRequestEmail($row->id))->handle();

        Mail::assertSentCount(1);
        Mail::assertSent(CommunityRequestMail::class, function ($mail) use ($provider, $item) {
            $html = $mail->render();

            return $mail->hasTo($provider->user->email) && $mail->locale === 'fr'
                && ! str_contains($html, '555-0777') && ! str_contains($html, 'evil.example.com')
                && ! str_contains($html, $item->email) && str_contains($html, '/email/unsubscribe/');
        });
        $this->assertSame('sent', $row->fresh()->status);
    }

    public function test_somebody_who_leaves_while_the_queue_drains_is_skipped(): void
    {
        $item = $this->item();
        $provider = $this->provider();
        $row = CommunityRequestNotification::create(['community_request_id' => $item->id, 'user_id' => $provider->user_id]);
        $provider->user->update(['broadcast_opt_out_at' => now()]);

        (new SendCommunityRequestEmail($row->id))->handle();

        Mail::assertNothingOutgoing();
        $this->assertSame('failed', $row->fresh()->status);
    }
}
