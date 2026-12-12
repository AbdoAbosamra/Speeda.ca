<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Location;
use App\Models\ServiceArea;
use App\Models\ServiceProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ApiV1DirectoryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Category $plumbing;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $section = Category::factory()->create(['slug' => 'home-property-services', 'is_section' => true, 'parent_id' => null]);
        $this->plumbing = Category::factory()->create([
            'name_en' => 'Plumbing', 'slug' => 'plumbing', 'parent_id' => $section->id, 'is_section' => false, 'is_active' => true,
        ]);

        $ottawa = Location::firstOrCreate(['city' => 'ottawa'], ['is_active' => true, 'country' => 'Canada']);
        $gatineau = Location::firstOrCreate(['city' => 'gatineau'], ['is_active' => true, 'country' => 'Canada']);

        $based = ServiceProvider::factory()->create([
            'user_id' => User::factory()->create(['is_active' => true])->id,
            'category_id' => $this->plumbing->id, 'location_id' => $ottawa->id, 'is_active' => true,
            'phone' => '+16135550101', 'whatsapp_number' => '+16135550101',
        ]);
        // Serves Gatineau too, through a service area.
        ServiceArea::create(['service_provider_id' => $based->id, 'location_id' => $gatineau->id, 'is_active' => true]);
        // Hidden listing: never counted.
        ServiceProvider::factory()->create([
            'user_id' => User::factory()->create(['is_active' => true])->id,
            'category_id' => $this->plumbing->id, 'location_id' => $ottawa->id, 'is_active' => false,
        ]);
    }

    private function token(array $abilities = ['read'], ?User $user = null): string
    {
        return ($user ?? $this->admin)->createToken('n8n', $abilities)->plainTextToken;
    }

    public function test_requests_without_a_valid_read_token_are_refused(): void
    {
        $this->getJson('/api/v1/categories')->assertUnauthorized();
        $this->get('/api/v1/categories')->assertUnauthorized(); // no Accept header, as n8n may send
        $this->withToken($this->token(['other']))->getJson('/api/v1/categories')->assertForbidden();

        $client = User::factory()->create(['role' => 'client']);
        $this->withToken($this->token(['read'], $client))->getJson('/api/v1/categories')->assertForbidden();
    }

    public function test_counts_match_the_public_list_and_carry_no_contact_details(): void
    {
        $token = $this->token();

        $categories = $this->withToken($token)->getJson('/api/v1/categories')->assertOk();
        $row = collect($categories->json('data'))->firstWhere('slug', 'plumbing');
        $this->assertSame(1, $row['providers_count']);
        $this->assertSame(url('/services/plumbing'), $row['url']);

        $regions = collect($this->withToken($token)->getJson('/api/v1/regions')->assertOk()->json('data'))->keyBy('key');
        $this->assertSame(1, $regions['cluster_ottawa']['providers_count']);
        $this->assertSame(1, $regions['cluster_gatineau']['providers_count']);
        $this->assertSame(0, $regions['cluster_brampton']['providers_count']);

        $coverage = $this->withToken($token)->getJson('/api/v1/coverage')->assertOk();
        $cell = collect($coverage->json('data'))->first(fn ($r) => $r['category_id'] === $this->plumbing->id && $r['region_key'] === 'cluster_gatineau');
        $this->assertSame(1, $cell['providers_count']);
        $this->assertSame(url('/services/plumbing/gatineau'), $cell['url']);

        $body = $categories->getContent().$coverage->getContent();
        $this->assertStringNotContainsString('6135550101', $body);
        $this->assertStringNotContainsString('@', $body);
    }

    public function test_admin_creates_and_revokes_a_token(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.api-tokens.store'), ['name' => 'n8n'])
            ->assertRedirect(route('admin.api-tokens.index'))
            ->assertSessionHas('new_token');
        $plain = session('new_token');

        $this->actingAs($this->admin)->get(route('admin.api-tokens.index'))->assertOk()->assertSee('n8n');
        auth()->guard('web')->logout();
        $this->app['auth']->forgetGuards();
        $this->withToken($plain)->getJson('/api/v1/regions')->assertOk();

        $token = $this->admin->tokens()->firstOrFail();
        $this->actingAs($this->admin)->delete(route('admin.api-tokens.destroy', $token))->assertRedirect();
        auth()->guard('web')->logout();
        $this->app['auth']->forgetGuards();
        $this->withToken($plain)->getJson('/api/v1/regions')->assertUnauthorized();
    }

    public function test_only_admins_reach_the_token_page(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $this->actingAs($client)->get(route('admin.api-tokens.index'))->assertForbidden();
    }
}
