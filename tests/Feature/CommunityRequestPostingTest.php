<?php

namespace Tests\Feature;

use App\Mail\CommunityRequestCode;
use App\Models\Category;
use App\Models\CommunityRequest;
use App\Models\Location;
use App\Models\User;
use App\Services\EmailCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class CommunityRequestPostingTest extends TestCase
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
    }

    private function data(array $overrides = []): array
    {
        return $overrides + [
            'author_name' => 'Sara Nasser',
            'email' => 'sara@example.com',
            'category_id' => $this->category->id,
            'location_id' => $this->city->id,
            'body' => 'My kitchen sink is leaking and I need a plumber.',
        ];
    }

    private function sentCode(): string
    {
        return Mail::sent(CommunityRequestCode::class)->last()->code;
    }

    public function test_the_form_opens(): void
    {
        $this->get(route('requests.create', ['lang' => 'ar']))->assertOk()->assertSee('انشر طلبك');
    }

    public function test_a_guest_confirms_the_email_before_anything_is_stored(): void
    {
        $this->post(route('requests.store'), $this->data(['email' => ' Sara@Example.com ']))
            ->assertRedirect(route('requests.verify'));
        $this->assertSame(0, CommunityRequest::count());
        Mail::assertSent(CommunityRequestCode::class, fn ($mail) => $mail->hasTo('sara@example.com'));

        $this->get(route('requests.verify'))->assertOk()->assertSee('sara@example.com');
        $this->post(route('requests.confirm'), ['code' => $this->sentCode()])
            ->assertRedirect(route('requests.thanks'))
            ->assertCookie(EmailCodeService::COOKIE);

        $request = CommunityRequest::sole();
        $this->assertSame('pending', $request->status);
        $this->assertSame('sara@example.com', $request->email);
        $this->assertNull($request->user_id);
        $this->get(route('requests.thanks'))->assertOk();
    }

    public function test_a_code_typed_with_arabic_digits_works(): void
    {
        $this->post(route('requests.store'), $this->data());
        $arabic = strtr($this->sentCode(), array_combine(range(0, 9), mb_str_split('٠١٢٣٤٥٦٧٨٩')));
        $this->post(route('requests.confirm'), ['code' => $arabic])->assertRedirect(route('requests.thanks'));
    }

    public function test_the_same_device_and_email_skips_the_code_but_another_email_does_not(): void
    {
        $cookie = app(EmailCodeService::class)->trustCookie('sara@example.com');
        $this->withCookie($cookie->getName(), $cookie->getValue());

        $this->post(route('requests.store'), $this->data())->assertRedirect(route('requests.thanks'));
        $this->assertSame(1, CommunityRequest::count());

        $this->post(route('requests.store'), $this->data(['email' => 'victim@example.com']))
            ->assertRedirect(route('requests.verify'));
        $this->assertSame(1, CommunityRequest::count());
    }

    public function test_the_device_is_forgotten_after_ninety_days(): void
    {
        $cookie = app(EmailCodeService::class)->trustCookie('sara@example.com');
        $this->travel(91)->days();
        $this->withCookie($cookie->getName(), $cookie->getValue())
            ->post(route('requests.store'), $this->data())->assertRedirect(route('requests.verify'));
    }

    public function test_changing_the_email_after_asking_for_a_code_needs_a_new_code(): void
    {
        $this->post(route('requests.store'), $this->data());
        $first = $this->sentCode();
        $this->post(route('requests.store'), $this->data(['email' => 'victim@example.com']));

        $this->post(route('requests.confirm'), ['code' => $first])->assertSessionHasErrors('code');
        $this->assertSame(0, CommunityRequest::count());
    }

    public function test_a_confirmed_account_posts_directly_under_its_own_name_and_email(): void
    {
        $user = User::factory()->client()->create(['name' => 'Omar Ali']);

        $this->actingAs($user)->post(route('requests.store'), $this->data())->assertRedirect(route('requests.thanks'));

        $request = CommunityRequest::sole();
        $this->assertSame([$user->id, 'Omar Ali', $user->email], [$request->user_id, $request->author_name, $request->email]);
        Mail::assertNothingSent();
    }

    public function test_an_account_with_an_unconfirmed_email_gets_the_code_at_its_own_email(): void
    {
        $user = User::factory()->client()->unverified()->create();

        $this->actingAs($user)->post(route('requests.store'), $this->data())->assertRedirect(route('requests.verify'));
        Mail::assertSent(CommunityRequestCode::class, fn ($mail) => $mail->hasTo($user->email));
        $this->post(route('requests.confirm'), ['code' => $this->sentCode()])->assertRedirect(route('requests.thanks'));
        $this->assertSame($user->id, CommunityRequest::sole()->user_id);
    }

    public function test_a_guest_using_an_existing_accounts_email_is_not_linked_or_logged_in(): void
    {
        User::factory()->client()->create(['email' => 'sara@example.com']);

        $this->post(route('requests.store'), $this->data());
        $this->post(route('requests.confirm'), ['code' => $this->sentCode()]);

        $this->assertNull(CommunityRequest::sole()->user_id);
        $this->assertGuest();
        $this->assertSame(1, User::count());
    }

    public function test_five_wrong_tries_cancel_the_code(): void
    {
        $this->post(route('requests.store'), $this->data());
        $code = $this->sentCode();
        foreach (range(1, 5) as $i) {
            $this->post(route('requests.confirm'), ['code' => $code === '000000' ? '111111' : '000000'])->assertSessionHasErrors('code');
        }

        $this->post(route('requests.confirm'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertSame(0, CommunityRequest::count());
    }

    public function test_the_code_expires_after_ten_minutes(): void
    {
        $this->post(route('requests.store'), $this->data());
        $this->travel(11)->minutes();
        $this->post(route('requests.confirm'), ['code' => $this->sentCode()])->assertSessionHasErrors('code');
    }

    public function test_one_email_gets_three_codes_an_hour_a_minute_apart(): void
    {
        $service = app(EmailCodeService::class);

        $this->assertSame(EmailCodeService::SENT, $service->send('a@example.com', '1.1.1.1')['status']);
        $this->assertSame(EmailCodeService::WAIT, $service->send('a@example.com', '1.1.1.1')['status']);
        foreach (range(1, 2) as $i) {
            $this->travel(61)->seconds();
            $this->assertSame(EmailCodeService::SENT, $service->send('a@example.com', '1.1.1.1')['status']);
        }
        $this->travel(61)->seconds();
        $this->assertSame(EmailCodeService::LIMIT, $service->send('A@example.com', '2.2.2.2')['status']);
    }

    public function test_one_address_cannot_flood_many_inboxes(): void
    {
        $service = app(EmailCodeService::class);
        foreach (range(1, 10) as $i) {
            $this->assertSame(EmailCodeService::SENT, $service->send("u{$i}@example.com", '1.1.1.1')['status']);
        }
        $this->assertSame(EmailCodeService::LIMIT, $service->send('u11@example.com', '1.1.1.1')['status']);
    }

    public function test_bad_input_is_refused(): void
    {
        Category::factory()->create(['parent_id' => $this->category->id]);
        $hidden = Location::factory()->inactive()->create();
        $bad = [
            'website' => 'http://spam',
            'author_name' => 'SPEEDA Support',
            'email' => 'nope',
            'category_id' => $this->category->id,
            'location_id' => $hidden->id,
            'body' => '<b></b>',
        ];
        $this->category = Category::factory()->create();

        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        foreach ($bad as $field => $value) {
            $this->post(route('requests.store'), $this->data([$field => $value]))->assertSessionHasErrors($field);
        }
        $this->post(route('requests.store'), $this->data(['body' => Str::repeat('a', 2001)]))->assertSessionHasErrors('body');
        Mail::assertNothingSent();
    }

    public function test_the_code_page_without_a_request_goes_back_to_the_form(): void
    {
        $this->get(route('requests.verify'))->assertRedirect(route('requests.create'));
        $this->post(route('requests.confirm'), ['code' => '123456'])->assertRedirect(route('requests.create'));
    }
}
