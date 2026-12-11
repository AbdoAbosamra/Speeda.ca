<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CommunityRequest;
use App\Models\CommunityRequestReply;
use App\Models\Location;
use App\Models\ServiceArea;
use App\Models\ServiceProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunityRequestReplyTest extends TestCase
{
    use RefreshDatabase;

    private ServiceProvider $provider;
    private CommunityRequest $item;

    protected function setUp(): void
    {
        parent::setUp();
        $this->provider = ServiceProvider::factory()->create([
            'user_id' => User::factory()->create(['role' => 'service_provider'])->id,
            'category_id' => Category::factory()->create()->id,
            'location_id' => Location::factory()->create()->id,
            'phone' => '6135550123',
        ]);
        $this->item = CommunityRequest::factory()->approved()->create([
            'category_id' => $this->provider->category_id,
            'location_id' => $this->provider->location_id,
        ]);
    }

    private function send(string $body, ?CommunityRequest $item = null)
    {
        return $this->actingAs($this->provider->user()->first())->post(route('requests.reply', $item ?? $this->item), ['body' => $body]);
    }

    public function test_a_reply_waits_for_review(): void
    {
        $this->send('I can come tomorrow morning.')->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('pending', CommunityRequestReply::sole()->status);
        $this->get(route('requests.show', $this->item))->assertOk()->assertSee('Waiting for review');
        auth()->logout();
        $this->get(route('requests.show', $this->item))->assertDontSee('I can come tomorrow morning.');
    }

    public function test_one_reply_each_and_editing_it_hides_it_again(): void
    {
        $this->send('I can come tomorrow morning.');
        $reply = CommunityRequestReply::sole();
        $reply->update(['status' => 'approved', 'reviewed_at' => now()]);

        $this->send('I can come tomorrow morning.');
        $this->assertSame('approved', $reply->fresh()->status, 'saving the same text changes nothing');

        $this->send('Actually I can come on Friday.');
        $this->assertSame(1, CommunityRequestReply::count());
        $this->assertSame(['pending', null], [$reply->fresh()->status, $reply->fresh()->reviewed_at]);
    }

    public function test_contact_details_are_refused(): void
    {
        foreach (['Call me 613-555-0123 please', 'اتصل بي ٦١٣٥٥٥٠١٢٣ الآن', 'Write to me@mail.com today', 'See www.my-site.ca for prices'] as $body) {
            $this->send($body)->assertSessionHasErrors('body');
        }
        $this->assertSame(0, CommunityRequestReply::count());
    }

    public function test_only_listed_providers_reply_and_only_to_open_requests(): void
    {
        $this->post(route('requests.reply', $this->item), ['body' => 'I can come tomorrow.'])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->client()->create())
            ->post(route('requests.reply', $this->item), ['body' => 'I can come tomorrow.'])->assertForbidden();

        $closed = CommunityRequest::factory()->closed()->create();
        $pending = CommunityRequest::factory()->create();
        $this->send('I can come tomorrow.', $closed)->assertSessionHasErrors('body');
        $this->send('I can come tomorrow.', $pending)->assertNotFound();

        $this->provider->update(['is_active' => false]);
        $this->send('I can come tomorrow.')->assertForbidden();
        $this->assertSame(0, CommunityRequestReply::count());
    }

    public function test_a_provider_cannot_answer_their_own_request_or_a_removed_reply(): void
    {
        $this->send('I can come tomorrow.');
        CommunityRequestReply::sole()->delete();
        $this->send('I can come on Friday.')->assertSessionHasErrors('body');

        $this->item->update(['user_id' => $this->provider->user_id]);
        $this->send('I can come on Friday.')->assertSessionHasErrors('body');
        $this->get(route('requests.show', $this->item))->assertOk();
    }

    public function test_requests_for_you_shows_only_the_providers_service_and_areas(): void
    {
        $area = Location::factory()->create();
        ServiceArea::create(['service_provider_id' => $this->provider->id, 'location_id' => $area->id, 'is_active' => true]);
        $inArea = CommunityRequest::factory()->approved()->create(['category_id' => $this->provider->category_id, 'location_id' => $area->id]);
        $elsewhere = CommunityRequest::factory()->approved()->create(['category_id' => $this->provider->category_id]);
        $otherService = CommunityRequest::factory()->approved()->create(['location_id' => $this->provider->location_id]);
        $closed = CommunityRequest::factory()->closed()->create(['category_id' => $this->provider->category_id, 'location_id' => $area->id]);

        $page = $this->actingAs($this->provider->user)->get(route('provider.requests.index'))->assertOk()
            ->assertSee(route('requests.show', $this->item))
            ->assertSee(route('requests.show', $inArea));
        foreach ([$elsewhere, $otherService, $closed] as $item) {
            $page->assertDontSee(route('requests.show', $item));
        }

        $this->actingAs(User::factory()->client()->create())->get(route('provider.requests.index'))->assertForbidden();
    }

    public function test_the_contact_response_carries_the_phone_for_the_call_button(): void
    {
        $this->postJson(route('service-providers.reveal-contact', $this->provider))
            ->assertOk()->assertJsonPath('tel_url', 'tel:+16135550123');
    }

    public function test_logging_in_to_reply_comes_back_to_the_request(): void
    {
        $page = route('requests.show', $this->item);
        $login = route('requests.reply.login', $this->item);

        $this->get($page)->assertOk()->assertSee($login, false);
        $this->get($login)->assertRedirect(route('login') . '?tab=login');
        $this->assertSame($page, session('url.intended'));
        $this->actingAs($this->provider->user()->first())->get($login)->assertRedirect($page);
    }

    public function test_a_customer_can_contact_several_providers_in_one_minute(): void
    {
        $id = $this->provider->id;
        for ($i = 0; $i < 4; $i++) {
            $this->postJson("/service-providers/{$id}/analytics/click", ['action_type' => 'click_whatsapp', 'source_page' => 'request']);
            $this->postJson("/service-providers/{$id}/reveal-contact")->assertOk();
        }
    }

    public function test_replying_is_limited_per_provider_not_per_network(): void
    {
        for ($i = 0; $i < 22; $i++) {
            $this->send("I can come tomorrow at {$i}.")->assertStatus(302);
            $this->travel(1)->minutes();
        }
    }
}
