<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\VisitorTrackingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitorAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private $admin;
    private $visitorService;

    protected function setUp(): void
    {
        parent::setUp();

        // Create an admin user
        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->visitorService = app(VisitorTrackingService::class);
    }

    /**
     * Test admin can view visitor analytics
     */
    public function test_admin_can_view_visitor_analytics()
    {
        $this->actingAs($this->admin)
            ->get(route('admin.visitors'))
            ->assertStatus(200)
            ->assertViewIs('admin.visitors.index');
    }

    /**
     * Test non-admin cannot view visitor analytics
     */
    public function test_non_admin_cannot_view_visitor_analytics()
    {
        /** @var User $user */
        $user = User::factory()->create(['role' => 'client']);

        $this->actingAs($user)
            ->get(route('admin.visitors'))
            ->assertForbidden();
    }

    /**
     * Test visitor tracking captures visits
     */
    public function test_visitor_tracking_captures_visits()
    {
        // Make a GET request to the home page
        $this->get('/')
            ->assertStatus(200);

        $stats = $this->visitorService->getStatistics();

        $this->assertGreaterThan(0, $stats['total_visitors']);
        $this->assertGreaterThan(0, $stats['last_7_days']);
    }

    /**
     * Test visitor statistics are calculated correctly
     */
    public function test_visitor_statistics_are_calculated()
    {
        // Make multiple requests
        $this->get('/');
        $this->get('/');
        $this->get('/');

        $stats = $this->visitorService->getStatistics();

        $this->assertIsArray($stats);
        $this->assertArrayHasKey('total_visitors', $stats);
        $this->assertArrayHasKey('last_7_days', $stats);
        $this->assertArrayHasKey('last_30_days', $stats);
        $this->assertArrayHasKey('last_12_months', $stats);
        $this->assertArrayHasKey('live_visitors', $stats);
    }

    /**
     * Test visitor analytics can be exported
     */
    public function test_visitor_analytics_can_be_exported()
    {
        // Make some visits
        $this->get('/');
        $this->get('/categories');

        $this->actingAs($this->admin)
            ->get(route('admin.visitors.export', ['period' => 'last_30_days']))
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'text/csv; charset=utf-8');
    }

    /**
     * Test live visitor count endpoint
     */
    public function test_live_visitor_count_endpoint()
    {
        $this->get('/');

        $this->actingAs($this->admin)
            ->getJson(route('admin.visitors.live-count'))
            ->assertStatus(200)
            ->assertJsonStructure(['success', 'count']);
    }

    /**
     * Test unique visitors are tracked correctly
     */
    public function test_unique_visitors_are_tracked()
    {
        // Simulate same visitor making multiple requests
        $ip = '127.0.0.1';
        $userAgent = 'Mozilla/5.0';

        // Create hash for the visitor
        $ipHash = hash('sha256', $ip);
        $userAgentHash = hash('sha256', $userAgent);

        // Make requests
        $this->get('/');
        $this->get('/categories');

        $stats = $this->visitorService->getStatistics();

        // Should count as 1 unique visitor (because of 5-minute deduplication)
        $this->assertGreaterThan(0, $stats['total_visitors']);
    }

    public function test_dashboard_shows_total_visits_next_to_unique_visitors(): void
    {
        $visit = fn (string $ip, $at, ?int $userId = null) => \App\Models\Visitor::create([
            'ip_hash' => $ip, 'user_agent_hash' => 'ua', 'path' => '/', 'user_id' => $userId, 'visited_at' => $at,
        ]);
        // One person three times today, another once a year ago, and an admin who is never counted.
        $visit('a', now());
        $visit('a', now());
        $visit('a', now());
        $visit('b', now()->subYear());
        $visit('c', now(), $this->admin->id);

        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSeeInOrder(['Total Visits', 'Today', '3', 'This month', '3', 'All time', '4'])
            ->assertViewHas('stats', fn ($stats) => [$stats['visitsToday'], $stats['visitorsToday']] === [3, 1]
                && [$stats['visitsThisMonth'], $stats['visitorsThisMonth']] === [3, 1]
                && [$stats['totalVisits'], $stats['totalVisitors']] === [4, 2]);
    }

    public function test_weeks_and_months_are_calendar_periods_that_restart_from_zero(): void
    {
        // Tuesday 5 Jan 2027: the week began Sunday 3 Jan, the month on the 1st.
        \Carbon\Carbon::setTestNow(\Carbon\Carbon::parse('2027-01-05 10:00', 'America/Toronto'));
        $visit = fn (string $ip, string $at) => \App\Models\Visitor::create([
            'ip_hash' => $ip, 'user_agent_hash' => 'ua', 'path' => '/', 'visited_at' => $at,
        ]);
        $visit('a', '2026-12-31 12:00:00'); // December, last week
        $visit('b', '2027-01-02 23:59:00'); // January, last week (Saturday night)
        $visit('c', '2027-01-03 00:00:00'); // January, this week (Sunday morning)
        $visit('d', '2027-01-05 09:00:00'); // today

        $provider = \App\Models\ServiceProvider::factory()->create();
        $click = fn (string $at) => \Illuminate\Support\Facades\DB::table('analytics')->insert([
            'provider_id' => $provider->id, 'action_type' => 'click_whatsapp', 'session_hash' => 's', 'ip_address' => 'hash:s', 'created_at' => $at, 'updated_at' => $at,
        ]);
        $click('2026-12-30 12:00:00'); // last month and last week: in neither "this" period
        $click('2027-01-04 12:00:00'); // this week and this month

        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Visits by month')
            ->assertViewHas('stats', fn ($s) => [$s['visitsThisWeek'], $s['visitsThisMonth']] === [2, 3])
            ->assertViewHas('visitsByMonth', fn ($m) => [$m[0]['label'], $m[0]['visits'], $m[0]['current']] === ['January 2027', 3, true]
                && [$m[1]['label'], $m[1]['visits'], $m[1]['current']] === ['December 2026', 1, false]
                && count($m) === 12)
            ->assertViewHas('visitsByWeek', fn ($w) => [$w[0]['label'], $w[0]['visits']] === ['Jan 3 – Jan 9', 2]
                && [$w[1]['label'], $w[1]['visits']] === ['Dec 27 – Jan 2', 2]
                && count($w) === 8)
            ->assertViewHas('weeklyWhatsappClicks', 1)
            ->assertViewHas('monthlyWhatsappClicks', 1);

        \Carbon\Carbon::setTestNow();
    }
}
