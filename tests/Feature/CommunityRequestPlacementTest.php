<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CommunityRequest;
use App\Models\Location;
use App\Services\CommunityRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CommunityRequestPlacementTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_home_page_always_offers_posting_and_lists_requests_once_there_are_six(): void
    {
        CommunityRequest::factory()->approved()->count(5)->create();
        $this->get(route('home'))->assertOk()
            ->assertSee(route('requests.create'))
            ->assertDontSee(__('requests.latest_title'));

        CommunityRequest::factory()->approved()->create();
        $this->get(route('home'))->assertOk()->assertSee(__('requests.latest_title'));
    }

    public function test_a_service_page_lists_its_own_requests(): void
    {
        $category = Category::factory()->create();
        $city = Location::factory()->montreal()->create();
        $mine = CommunityRequest::factory()->approved()->create(['category_id' => $category->id, 'location_id' => $city->id]);
        $elsewhere = CommunityRequest::factory()->approved()->create(['category_id' => $category->id]);
        $other = CommunityRequest::factory()->approved()->create();

        $this->get(route('service-providers.index', ['category' => $category->slug]))->assertOk()
            ->assertSee(route('requests.show', $mine))
            ->assertSee(route('requests.show', $elsewhere))
            ->assertDontSee(route('requests.show', $other))
            ->assertSee(route('requests.create', ['category_id' => $category->id]));
        $this->followingRedirects()->get(route('service-providers.index', ['category' => $category->slug, 'location' => $city->id]))->assertOk()
            ->assertSee(route('requests.show', $mine))
            ->assertDontSee(route('requests.show', $elsewhere));
        $this->get(route('service-providers.index'))->assertOk()->assertDontSee(route('requests.show', $mine));
    }

    public function test_secret_links_are_kept_from_google_analytics(): void
    {
        config(['services.google_analytics.measurement_id' => 'G-TEST']);
        $item = CommunityRequest::factory()->approved()->create();

        $this->get(route('requests.show', $item))->assertSee('gtag/js', false);
        $this->get(app(CommunityRequestService::class)->ownerUrl($item))->assertOk()->assertDontSee('gtag/js', false);
        $this->get(URL::signedRoute('requests.unsubscribe', ['hash' => hash('sha256', 'a@b.com')]))->assertOk()->assertDontSee('gtag/js', false);
    }
}
