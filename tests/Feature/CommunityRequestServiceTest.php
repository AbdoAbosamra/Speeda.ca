<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CommunityRequest;
use App\Models\Location;
use App\Models\ServiceProvider;
use App\Models\User;
use App\Services\CommunityRequestReview;
use App\Services\CommunityRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The customer picks a main service; everybody under it gets the request. */
class CommunityRequestServiceTest extends TestCase
{
    use RefreshDatabase;

    private Category $section;
    private Location $city;

    protected function setUp(): void
    {
        parent::setUp();
        $this->section = Category::factory()->section()->create();
        $this->city = Location::factory()->montreal()->create();
    }

    private function service(string $slug, Category $parent): Category
    {
        return Category::factory()->create(['parent_id' => $parent->id, 'slug' => $slug, 'name_en' => $slug]);
    }

    private function providerIn(Category $category): ServiceProvider
    {
        return ServiceProvider::factory()->create([
            'user_id' => User::factory()->create(['role' => 'service_provider'])->id,
            'category_id' => $category->id,
            'location_id' => $this->city->id,
        ]);
    }

    private function postRequest(int $categoryId): CommunityRequest
    {
        $this->actingAs(User::factory()->client()->create(['google_id' => 'g1']))->post(route('requests.store'), [
            'category_id' => $categoryId, 'location_id' => $this->city->id, 'body' => 'I need somebody to help me this week.',
        ])->assertSessionHasNoErrors();
        $request = CommunityRequest::sole();
        $request->update(['status' => 'approved', 'closes_at' => now()->addDays(9)]);

        return $request;
    }

    private function assertReaches(CommunityRequest $request, ServiceProvider ...$providers): void
    {
        $invited = app(CommunityRequestReview::class)->audienceQuery($request, 'matching')->pluck('id')->sort()->values()->all();
        $this->assertSame(array_map(fn ($p) => $p->id, $providers), $invited);

        foreach (ServiceProvider::all() as $provider) {
            $this->assertSame(in_array($provider->id, $invited), app(CommunityRequestService::class)->openFor($provider->fresh())->exists(), (string) $provider->id);
        }
    }

    public function test_a_main_service_reaches_the_providers_of_its_branches(): void
    {
        $main = $this->service('car-repair', $this->section);
        $tires = $this->service('tires', $main);
        $other = $this->service('towing', $this->section);
        [$mechanic, $tireShop] = [$this->providerIn($main), $this->providerIn($tires)];
        $this->providerIn($other);

        $this->get(route('requests.create', ['category_id' => $tires->id]))->assertOk()
            ->assertSee('<option value="' . $main->id . '" selected', false)
            ->assertDontSee('<option value="' . $tires->id . '"', false);

        $request = $this->postRequest($main->id);
        $this->assertReaches($request, $mechanic, $tireShop);

        foreach (['car-repair' => true, 'tires' => true, 'towing' => false] as $slug => $shown) {
            $page = $this->get(route('service-providers.index', ['category' => $slug]))->assertOk();
            $shown ? $page->assertSee(route('requests.show', $request)) : $page->assertDontSee(route('requests.show', $request));
        }
    }

    public function test_services_the_site_lists_as_one_are_asked_for_as_one(): void
    {
        $repair = $this->service('home-repair-maintenance', $this->section);
        $plumbing = $this->service('plumbing', $repair);
        $renovation = $this->service('home-renovation', $this->section);
        [$plumber, $renovator] = [$this->providerIn($plumbing), $this->providerIn($renovation)];

        $form = $this->get(route('requests.create'))->assertOk()
            ->assertSee('Renovation and Construction')->assertDontSee('home-repair-maintenance');
        preg_match('/<option value="(\d+)"[^>]*>Renovation and Construction/', $form->getContent(), $m);

        $request = $this->postRequest((int) $m[1]);
        $this->assertReaches($request, $plumber, $renovator);

        foreach ([
            route('requests.show', $request),
            route('requests.index'),
            route('service-providers.index', ['category' => 'renovation-and-construction']),
            route('service-providers.index', ['category' => 'plumbing']),
        ] as $url) {
            $this->get($url)->assertOk()->assertSee('Renovation and Construction in Montreal');
        }
        $this->get(route('requests.show', $request))->assertSee('href="'.route('service-providers.index', ['category' => 'renovation-and-construction', 'city' => 'montreal']).'"', false);
    }

    public function test_others_is_listed_once_and_last(): void
    {
        $this->service('zebra', $this->section);
        foreach (['others-1' => 9, 'others-child' => 1] as $slug => $order) {
            $general = $this->service($slug, $this->section);
            $general->update(['name_en' => 'Others', 'sort_order' => $order]);
        }

        preg_match_all('/<option value="(\d+)"[^>]*>(zebra|Others)</', $this->get(route('requests.create'))->getContent(), $m);
        $this->assertSame(['zebra', 'Others'], $m[2]);
        $this->assertSame((string) $general->id, $m[1][1]);
    }
}
