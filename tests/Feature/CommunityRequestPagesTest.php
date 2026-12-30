<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CommunityRequest;
use App\Models\CommunityRequestReply;
use App\Models\Location;
use App\Models\ServiceProvider;
use App\Models\User;
use App\Services\CommunityRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunityRequestPagesTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;
    private Location $city;

    protected function setUp(): void
    {
        parent::setUp();
        $this->category = Category::factory()->create();
        $this->city = Location::factory()->montreal()->create();
    }

    private function item(array $attributes = [], string $state = 'approved'): CommunityRequest
    {
        $factory = CommunityRequest::factory();

        return ($state === 'pending' ? $factory : $factory->{$state}())
            ->create($attributes + ['category_id' => $this->category->id, 'location_id' => $this->city->id]);
    }

    private function provider(array $attributes = []): ServiceProvider
    {
        return ServiceProvider::factory()->create($attributes + [
            'user_id' => User::factory()->create(['role' => 'service_provider'])->id,
            'category_id' => $this->category->id,
            'location_id' => $this->city->id,
            'phone' => '6135550123',
            'whatsapp_number' => '+16135550199',
        ]);
    }

    private function reply(CommunityRequest $item, ?ServiceProvider $provider = null, array $attributes = []): CommunityRequestReply
    {
        return CommunityRequestReply::factory()->approved()->create($attributes + [
            'community_request_id' => $item->id,
            'service_provider_id' => ($provider ?? $this->provider())->id,
        ]);
    }

    public function test_only_reviewed_requests_are_public(): void
    {
        $pending = $this->item(state: 'pending');
        $rejected = $this->item(['status' => 'rejected']);
        $open = $this->item();

        $this->get(route('requests.show', $pending))->assertNotFound();
        $this->get(route('requests.show', $rejected))->assertNotFound();
        $this->get(route('requests.show', $open))->assertOk();

        $this->get(route('requests.index'))->assertOk()
            ->assertSee(route('requests.show', $open))
            ->assertDontSee(route('requests.show', $pending))
            ->assertDontSee(route('requests.show', $rejected));
    }

    public function test_deleted_and_long_unanswered_requests_are_gone(): void
    {
        $deleted = $this->item();
        $deleted->delete();
        $stale = $this->item(['closed_at' => now()->subDays(91)], 'closed');
        $answered = $this->item(['closed_at' => now()->subDays(91)], 'closed');
        $this->reply($answered);

        $this->get(route('requests.show', $deleted))->assertStatus(410);
        $this->get(route('requests.show', $stale))->assertStatus(410);
        $this->get(route('requests.show', $answered))->assertOk();
    }

    public function test_an_old_slug_moves_to_the_right_one(): void
    {
        $item = $this->item();

        $this->get("/requests/{$item->id}-old-name?src=x")->assertStatus(301)->assertRedirect(route('requests.show', $item) . '?src=x');
        $this->get("/requests/{$item->id}")->assertStatus(301);
        $this->get('/requests/99999-x')->assertNotFound();
    }

    public function test_the_page_never_holds_private_contact_details(): void
    {
        $item = $this->item([
            'author_name' => 'Sara Nasser',
            'email' => 'sara.private@example.com',
            'body' => 'Call me on 613-555-0777 or ٦١٣٥٥٥٠٧٧٧ or me@mail.com <script>alert(1)</script>',
        ]);
        $this->reply($item);

        $html = $this->get(route('requests.show', $item))->assertOk()
            ->assertSee('Sara N.')->assertSee('&lt;/script&gt;</p>', false)->getContent();

        foreach (['sara.private', 'Nasser', '555-0777', '٠٧٧٧', 'me@mail.com', '6135550123', '16135550199'] as $secret) {
            $this->assertStringNotContainsString($secret, $html);
        }
    }

    public function test_a_hidden_provider_takes_their_reply_with_them(): void
    {
        $item = $this->item();
        $provider = $this->provider();
        $this->reply($item, $provider, ['body' => 'I can fix it tomorrow.']);

        $this->get(route('requests.show', $item))->assertSee('I can fix it tomorrow.');
        $provider->user->update(['is_active' => false]);
        $this->get(route('requests.show', $item))->assertOk()->assertDontSee('I can fix it tomorrow.');
    }

    public function test_only_a_real_question_with_a_real_answer_is_indexed(): void
    {
        $long = str_repeat('A detailed sentence about the job. ', 6);
        $item = $this->item(['body' => $long, 'locale' => 'ar']);
        $url = route('requests.show', $item);

        $this->get($url)->assertSee('noindex', false)->assertDontSee('QAPage', false)
            ->assertDontSee('hreflang', false)->assertSee('<html lang="ar"', false);

        $reply = $this->reply($item, null, ['body' => 'Short answer here.']);
        $this->get($url)->assertSee('noindex', false);

        $reply->update(['body' => $long]);
        $this->get($url)->assertDontSee('noindex', false)->assertSee('{"@context":"https://schema.org","@type":"QAPage"', false);
    }

    public function test_the_sitemap_lists_only_requests_worth_indexing(): void
    {
        $long = str_repeat('A detailed sentence about the job. ', 6);
        $good = $this->item(['body' => $long]);
        $this->reply($good, null, ['body' => $long]);
        $thin = $this->item();

        $path = public_path('sitemap.xml');
        $backup = is_file($path) ? file_get_contents($path) : null;
        try {
            app(\App\Domain\SEO\Services\SitemapService::class)->generate();
            $xml = file_get_contents($path);
        } finally {
            $backup === null ? @unlink($path) : file_put_contents($path, $backup);
        }

        $this->assertStringContainsString(route('requests.show', $good), $xml);
        $this->assertStringNotContainsString(route('requests.show', $thin), $xml);
        $this->assertStringContainsString('<loc>' . route('requests.index') . '</loc>', $xml);
    }

    public function test_the_list_filters_by_service_and_city(): void
    {
        $here = $this->item();
        $other = $this->item(['category_id' => Category::factory()->create()->id]);

        $this->get(route('requests.index', ['category' => $this->category->id]))->assertOk()
            ->assertSee(route('requests.show', $here))->assertDontSee(route('requests.show', $other))
            ->assertSee('noindex', false);
    }

    public function test_the_customer_manages_the_request_from_a_signed_link_only(): void
    {
        $item = $this->item();
        $url = app(CommunityRequestService::class)->ownerUrl($item);

        $this->get(route('requests.owner', $item))->assertForbidden();
        $this->get($url . '&lang=ar')->assertOk();
        $this->assertSame('approved', $item->fresh()->status);

        preg_match('#action="([^"]+/close[^"]+)"#', $this->get($url)->assertOk()->getContent(), $m);
        $this->post(route('requests.close', $item))->assertForbidden();
        $this->post(html_entity_decode($m[1]))->assertRedirect();
        $this->assertSame(['closed', 'customer'], [$item->fresh()->status, $item->fresh()->closed_by]);
    }

    public function test_a_request_under_review_cannot_be_closed(): void
    {
        $item = $this->item(state: 'pending');

        $this->assertFalse(app(CommunityRequestService::class)->close($item));
        $this->assertSame('pending', $item->fresh()->status);
    }

    public function test_daily_upkeep_closes_and_anonymises(): void
    {
        $due = $this->item(['closes_at' => now()->subMinute()]);
        $open = $this->item();
        $old = $this->item(['closed_at' => now()->subMonths(13)], 'closed');
        $oldPending = $this->item(['created_at' => now()->subMonths(13)], 'pending');

        $this->artisan('community-requests:maintain')->assertSuccessful();

        $this->assertSame(['closed', 'auto'], [$due->fresh()->status, $due->fresh()->closed_by]);
        $this->assertSame('approved', $open->fresh()->status);
        $this->assertNotNull($open->fresh()->email);
        $this->assertNotNull($oldPending->fresh()->email);
        $old->refresh();
        $this->assertNull($old->email);
        $this->assertNull($old->author_name);
        $this->assertNotEmpty($old->body);
    }

    public function test_a_request_is_shared_on_whatsapp_only(): void
    {
        $item = $this->item(['body' => 'My sink leaks, call 613-555-0777 tonight please.']);

        $html = $this->get(route('requests.show', $item))->assertOk()->assertDontSee('facebook.com/sharer', false)->getContent();

        preg_match('#href="https://wa\.me/\?text=([^"]+)"#', $html, $m);
        $message = rawurldecode($m[1] ?? '');
        $this->assertStringContainsString('My sink leaks', $message);
        $this->assertStringContainsString(route('requests.show', $item), $message);
        $this->assertStringNotContainsString('555-0777', $message);
    }

    public function test_shares_are_counted_once_per_visitor_and_never_for_admins(): void
    {
        // A browser keeps its session cookie between requests; the test client does not.
        $this->withCookie(config('session.cookie'), str_repeat('s', 40))->withCredentials();
        $item = $this->item();
        $share = fn (string $channel, ?CommunityRequest $of = null) => $this->postJson(route('requests.share', $of ?? $item), ['channel' => $channel]);

        $share('whatsapp')->assertOk()->assertJson(['recorded' => true]);
        $share('whatsapp')->assertOk()->assertJson(['recorded' => false]);
        $share('copy')->assertOk()->assertJson(['recorded' => true]);
        $share('facebook')->assertUnprocessable();
        $share('whatsapp', $this->item(state: 'pending'))->assertNotFound();
        $this->assertSame(['whatsapp', 'copy'], $item->shares()->orderBy('id')->pluck('channel')->all());

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $other = $this->item();
        $share('whatsapp', $other)->assertOk()->assertJson(['recorded' => false]);
        $this->assertSame(0, $other->shares()->count());
    }
}
