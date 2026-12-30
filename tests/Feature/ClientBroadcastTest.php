<?php

namespace Tests\Feature;

use App\Jobs\SendProviderBroadcastEmail;
use App\Mail\Provider\BroadcastEmail;
use App\Models\Category;
use App\Models\Location;
use App\Models\ProviderBroadcast;
use App\Models\ProviderBroadcastRecipient;
use App\Models\ServiceProvider;
use App\Models\User;
use App\Services\ProviderBroadcastService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * Emailing clients: the "All clients" audience on the shared broadcast page,
 * and the separate "Email All Clients" page that is locked to it.
 */
class ClientBroadcastTest extends TestCase
{
    use RefreshDatabase;

    private const CLIENT_FOOTER = 'receiving this because you have an account on Speeda.';
    private const PROVIDER_FOOTER = 'receiving this because you registered as a service provider on Speeda.';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    private function makeClient(array $attributes = []): User
    {
        return User::factory()->create($attributes + ['role' => 'client', 'is_active' => true]);
    }

    private function makeProvider(): ServiceProvider
    {
        $provider = ServiceProvider::factory()
            ->forLocation(Location::factory()->create(['city' => 'ClientCity_' . uniqid()])->id)
            ->forCategory(Category::factory()->create()->id)
            ->create(['is_active' => true]);

        $provider->user->update(['role' => 'service_provider', 'is_active' => true]);

        return $provider->fresh('user');
    }

    private function draft(string $audience = ProviderBroadcast::AUDIENCE_CLIENTS): ProviderBroadcast
    {
        return ProviderBroadcast::create([
            'subject' => 'News for {{ provider_name }}',
            'body' => '<p>Hello {{ provider_name }}</p>',
            'audience' => $audience,
            'status' => ProviderBroadcast::STATUS_DRAFT,
            'created_by' => $this->admin->id,
        ]);
    }

    /* ================================================================== */
    /*  Who receives it                                                    */
    /* ================================================================== */

    public function test_only_reachable_clients_are_queued(): void
    {
        Queue::fake();
        $this->actingAs($this->admin);

        $wanted = [$this->makeClient()->id, $this->makeClient()->id];

        $this->makeProvider();
        $this->makeClient(['is_active' => false]);
        $this->makeClient(['broadcast_opt_out_at' => now()]);
        $this->makeClient(['email_opt_out_at' => now()]);
        $this->makeClient(['email' => 'not-an-address']);
        $this->makeClient()->delete();

        $broadcast = $this->draft();
        $this->post(route('admin.broadcasts.send', $broadcast), ['confirm' => 'SEND', 'audience' => 'clients']);

        $this->assertEqualsCanonicalizing($wanted, ProviderBroadcastRecipient::pluck('user_id')->all());
        $this->assertSame(2, $broadcast->fresh()->recipients_total);
        Queue::assertPushed(SendProviderBroadcastEmail::class, 2);
    }

    public function test_a_provider_or_admin_whose_role_says_client_is_not_a_client(): void
    {
        $client = $this->makeClient();

        // An admin switched this provider to "client"; the business page stays.
        $this->makeProvider()->user->update(['role' => 'client']);

        // An admin by the ADMINS setting, whatever the role column says.
        $this->makeClient(['email' => 'owner@example.com']);
        config(['auth.admins' => ['owner@example.com']]);

        $service = app(ProviderBroadcastService::class);

        $this->assertSame([$client->id], $service->recipientQuery('clients')->pluck('id')->all());
        $this->assertSame(1, $service->audienceCount('clients'));
    }

    public function test_provider_audiences_never_reach_a_client(): void
    {
        Queue::fake();
        $this->makeClient();
        $provider = $this->makeProvider();

        app(ProviderBroadcastService::class)->queue($this->draft(ProviderBroadcast::AUDIENCE_ALL));

        $this->assertSame([$provider->id], ProviderBroadcastRecipient::pluck('service_provider_id')->all());
        $this->assertSame([null], ProviderBroadcastRecipient::pluck('user_id')->all());
    }

    public function test_the_same_client_cannot_be_added_to_one_broadcast_twice(): void
    {
        $row = [
            'provider_broadcast_id' => $this->draft()->id,
            'user_id' => $this->makeClient()->id,
            'email' => 'one@example.com',
        ];

        ProviderBroadcastRecipient::insertOrIgnore($row);
        ProviderBroadcastRecipient::insertOrIgnore($row);

        $this->assertSame(1, ProviderBroadcastRecipient::count());
    }

    public function test_a_client_gets_their_name_the_client_footer_and_an_unsubscribe_link(): void
    {
        Mail::fake();
        $this->actingAs($this->admin);
        $client = $this->makeClient(['name' => 'Mona Client']);

        $broadcast = $this->draft();
        $this->post(route('admin.broadcasts.send', $broadcast), ['confirm' => 'SEND']);

        Mail::assertSent(BroadcastEmail::class, 1);
        Mail::assertSent(BroadcastEmail::class, function (BroadcastEmail $mail) use ($client) {
            $html = $mail->render();

            return $mail->hasTo($client->email)
                && str_contains($html, 'Hello Mona Client')
                && str_contains($html, self::CLIENT_FOOTER)
                && ! str_contains($html, self::PROVIDER_FOOTER)
                && str_contains($html, '/email/unsubscribe/' . $client->id);
        });
        $this->assertSame(ProviderBroadcast::STATUS_SENT, $broadcast->fresh()->status);
    }

    public function test_a_client_who_unsubscribes_mid_send_is_not_mailed(): void
    {
        Queue::fake();
        Mail::fake();
        $client = $this->makeClient();
        app(ProviderBroadcastService::class)->queue($this->draft());

        $client->update(['email_opt_out_at' => now()]);
        $recipient = ProviderBroadcastRecipient::first();
        (new SendProviderBroadcastEmail($recipient->id))->handle(app(ProviderBroadcastService::class));

        Mail::assertNothingSent();
        $this->assertSame(ProviderBroadcastRecipient::STATUS_FAILED, $recipient->fresh()->status);
    }

    /* ================================================================== */
    /*  "All clients" on the shared page                                   */
    /* ================================================================== */

    public function test_the_shared_form_offers_all_clients_with_their_count(): void
    {
        $this->actingAs($this->admin);
        $this->makeClient();
        $this->makeClient();
        $this->makeProvider();

        $this->get(route('admin.broadcasts.create'))
            ->assertOk()
            ->assertSee('All providers (1)')
            ->assertSee('All clients (2)');

        $this->get(route('admin.broadcasts.edit', $this->draft()))->assertSee('Send to 2 Clients');
    }

    public function test_the_shared_list_says_who_each_email_is_for(): void
    {
        $this->actingAs($this->admin);
        $this->draft();
        $this->draft(ProviderBroadcast::AUDIENCE_INCOMPLETE);

        $this->get(route('admin.broadcasts.index'))
            ->assertOk()
            ->assertSee('Email Providers &amp; Clients', false)
            ->assertSee('All clients')
            ->assertSee('Incomplete profiles, below 100%');
    }

    public function test_the_preview_footer_follows_the_chosen_audience(): void
    {
        $this->actingAs($this->admin);
        $copy = ['subject' => 'Hi', 'body' => '<p>Hello</p>'];

        $this->post(route('admin.broadcasts.preview'), $copy + ['audience' => 'clients'])
            ->assertOk()->assertSee(self::CLIENT_FOOTER);
        $this->post(route('admin.broadcasts.preview'), $copy + ['audience' => 'all'])
            ->assertOk()->assertSee(self::PROVIDER_FOOTER);
    }

    /* ================================================================== */
    /*  The separate clients page                                          */
    /* ================================================================== */

    public function test_only_admins_reach_the_clients_page_and_it_is_in_the_menu(): void
    {
        $this->get(route('admin.client_broadcasts.index'))->assertRedirect(route('login'));

        $this->actingAs($this->admin);
        $this->get(route('admin.dashboard'))
            ->assertSee(route('admin.client_broadcasts.index'), false)
            ->assertSee('Email All Clients');
    }

    public function test_the_clients_page_lists_client_emails_only(): void
    {
        $this->actingAs($this->admin);
        $this->draft()->update(['subject' => 'For the clients']);
        $this->draft(ProviderBroadcast::AUDIENCE_ALL)->update(['subject' => 'For the providers']);

        $this->get(route('admin.client_broadcasts.index'))
            ->assertOk()
            ->assertSee('For the clients')
            ->assertDontSee('For the providers');
    }

    public function test_the_clients_page_has_no_provider_choice_and_ignores_a_forged_one(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('admin.client_broadcasts.create'))
            ->assertOk()
            ->assertSee('All clients (0)')
            ->assertDontSee('All providers');

        $copy = ['subject' => 'Hi', 'body' => '<p>Hello</p>', 'audience' => 'all'];
        $response = $this->post(route('admin.client_broadcasts.store'), $copy);
        $broadcast = ProviderBroadcast::sole();
        $response->assertRedirect(route('admin.client_broadcasts.edit', $broadcast));
        $this->assertSame('clients', $broadcast->audience);

        $this->put(route('admin.client_broadcasts.update', $broadcast), $copy);
        $this->assertSame('clients', $broadcast->fresh()->audience);

        $this->post(route('admin.client_broadcasts.preview'), $copy)->assertSee(self::CLIENT_FOOTER);
    }

    public function test_the_whole_send_stays_on_the_clients_page(): void
    {
        Mail::fake();
        $this->actingAs($this->admin);
        $client = $this->makeClient();
        $this->makeProvider();
        $broadcast = $this->draft();

        $this->get(route('admin.client_broadcasts.edit', $broadcast))
            ->assertOk()
            ->assertSee('Send to 1 Clients')
            // A bare confirm() here is the form's own "confirm" input, and the question never shows.
            ->assertSee("return window.confirm('Send this email to 1 clients?", false)
            ->assertSee(route('admin.client_broadcasts.send', $broadcast), false)
            ->assertDontSee('/admin/broadcasts/' . $broadcast->id, false);

        $this->post(route('admin.client_broadcasts.send', $broadcast), ['confirm' => 'SEND', 'audience' => 'clients'])
            ->assertRedirect(route('admin.client_broadcasts.show', $broadcast));

        Mail::assertSent(BroadcastEmail::class, 1);
        Mail::assertSent(BroadcastEmail::class, fn ($mail) => $mail->hasTo($client->email));

        $this->get(route('admin.client_broadcasts.show', $broadcast))
            ->assertOk()
            ->assertSee($client->email)
            ->assertSee(route('admin.client_broadcasts.progress', $broadcast), false);
    }

    public function test_a_provider_email_is_not_found_on_the_clients_page(): void
    {
        Mail::fake();
        $this->actingAs($this->admin);
        $this->makeProvider();
        $broadcast = $this->draft(ProviderBroadcast::AUDIENCE_ALL);
        $url = fn (string $action) => route('admin.client_broadcasts.' . $action, $broadcast);

        $this->get($url('edit'))->assertNotFound();
        $this->get($url('show'))->assertNotFound();
        $this->get($url('progress'))->assertNotFound();
        $this->put($url('update'), ['subject' => 'Hi', 'body' => '<p>Hello</p>'])->assertNotFound();
        $this->delete($url('destroy'))->assertNotFound();
        $this->post($url('send'), ['confirm' => 'SEND'])->assertNotFound();
        $this->post($url('send_test'), ['test_email' => 'a@example.com'])->assertNotFound();

        Mail::assertNothingSent();
        $this->assertSame('all', $broadcast->fresh()->audience);
    }
}
