<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CommunityRequest;
use App\Models\CommunityRequestReply;
use App\Models\CommunityRequestReplyTemplate;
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
    private CommunityRequestReplyTemplate $tomorrow;
    private CommunityRequestReplyTemplate $friday;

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
        $this->tomorrow = CommunityRequestReplyTemplate::factory()->create([
            'body_ar' => 'يمكنني الحضور صباح الغد.',
            'body_en' => 'I can come tomorrow morning.',
            'body_fr' => 'Je peux venir demain matin.',
            'sort_order' => 1,
        ]);
        $this->friday = CommunityRequestReplyTemplate::factory()->create([
            'body_ar' => 'في الواقع يمكنني الحضور يوم الجمعة.',
            'body_en' => 'Actually I can come on Friday.',
            'body_fr' => 'En fait, je peux venir vendredi.',
            'sort_order' => 2,
        ]);
    }

    private function send(CommunityRequestReplyTemplate|int $template, ?CommunityRequest $item = null)
    {
        $id = $template instanceof CommunityRequestReplyTemplate ? $template->id : $template;

        return $this->actingAs($this->provider->user()->first())
            ->post(route('requests.reply', $item ?? $this->item), ['template_id' => $id]);
    }

    public function test_a_reply_is_published_at_once_without_review(): void
    {
        $this->send($this->tomorrow)->assertSessionHasNoErrors()->assertRedirect();

        $reply = CommunityRequestReply::sole();
        $this->assertSame('approved', $reply->status);
        $this->assertSame($this->tomorrow->id, $reply->community_request_reply_template_id);
        $this->assertSame('I can come tomorrow morning.', $reply->body);
        $this->assertNotNull($reply->reviewed_at);
        $this->assertNotNull($this->item->fresh()->first_reply_at);

        auth()->logout();
        $this->get(route('requests.show', $this->item))->assertOk()->assertSee('I can come tomorrow morning.');
    }

    public function test_the_reply_is_sent_in_the_customers_language(): void
    {
        $this->item->update(['locale' => 'ar']);

        $this->send($this->tomorrow)->assertSessionHasNoErrors();

        $this->assertSame('يمكنني الحضور صباح الغد.', CommunityRequestReply::sole()->body);
    }

    public function test_one_reply_each_and_choosing_another_template_updates_it(): void
    {
        $this->send($this->tomorrow);
        $reply = CommunityRequestReply::sole();

        $this->send($this->tomorrow);
        $this->assertSame(1, CommunityRequestReply::count(), 'saving the same template changes nothing');
        $this->assertSame('approved', $reply->fresh()->status);

        $this->send($this->friday);
        $this->assertSame(1, CommunityRequestReply::count());
        $this->assertSame('Actually I can come on Friday.', $reply->fresh()->body);
        $this->assertSame($this->friday->id, $reply->fresh()->community_request_reply_template_id);
        $this->assertSame('approved', $reply->fresh()->status, 'an updated reply stays public');
    }

    public function test_only_active_templates_can_be_chosen(): void
    {
        $hidden = CommunityRequestReplyTemplate::factory()->inactive()->create();

        $this->send($hidden)->assertSessionHasErrors('template_id');
        $this->send(999999)->assertSessionHasErrors('template_id');

        auth()->logout();
        $this->post(route('requests.reply', $this->item), [])->assertRedirect(route('login'));
        $this->assertSame(0, CommunityRequestReply::count());
    }

    public function test_only_listed_providers_reply_and_only_to_open_requests(): void
    {
        $this->post(route('requests.reply', $this->item), ['template_id' => $this->tomorrow->id])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->client()->create())
            ->post(route('requests.reply', $this->item), ['template_id' => $this->tomorrow->id])->assertForbidden();

        $closed = CommunityRequest::factory()->closed()->create();
        $pending = CommunityRequest::factory()->create();
        $this->send($this->tomorrow, $closed)->assertSessionHasErrors('template_id');
        $this->send($this->tomorrow, $pending)->assertNotFound();

        $this->provider->update(['is_active' => false]);
        $this->send($this->tomorrow)->assertForbidden();
        $this->assertSame(0, CommunityRequestReply::count());
    }

    public function test_a_provider_cannot_answer_their_own_request_or_a_removed_reply(): void
    {
        $this->send($this->tomorrow);
        CommunityRequestReply::sole()->delete();
        $this->send($this->friday)->assertSessionHasErrors('template_id');

        $this->item->update(['user_id' => $this->provider->user_id]);
        $this->send($this->friday)->assertSessionHasErrors('template_id');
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

    public function test_the_reply_form_offers_only_active_templates(): void
    {
        $hidden = CommunityRequestReplyTemplate::factory()->inactive()->create([
            'body_ar' => 'قالب مخفي لا يجب أن يظهر.',
            'body_en' => 'Hidden template that must not appear.',
            'body_fr' => 'Modèle caché qui ne doit pas apparaître.',
        ]);

        $this->actingAs($this->provider->user)->get(route('requests.show', $this->item))
            ->assertOk()
            ->assertSee('I can come tomorrow morning.')
            ->assertSee('Actually I can come on Friday.')
            ->assertDontSee('Hidden template that must not appear.')
            ->assertDontSee('<option value="' . $hidden->id . '"', false);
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
            $this->send($i % 2 === 0 ? $this->tomorrow : $this->friday)->assertStatus(302);
            $this->travel(1)->minutes();
        }
    }
}
