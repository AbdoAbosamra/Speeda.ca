<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CommunityRequest;
use App\Models\CommunityRequestReply;
use App\Models\Location;
use App\Support\ContactText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunityRequestModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_link_is_english_from_the_category_and_city(): void
    {
        $request = CommunityRequest::factory()->create([
            'category_id' => Category::factory()->create(['name' => 'سباكة', 'name_en' => 'Plumbing'])->id,
            'location_id' => Location::factory()->montreal()->create()->id,
        ]);

        $this->assertSame("{$request->id}-plumbing-montreal", $request->getRouteKey());
        $this->assertTrue((new CommunityRequest)->resolveRouteBinding($request->id . '-anything')->is($request));
    }

    public function test_the_public_name_never_shows_more_than_the_first_name(): void
    {
        $name = fn (?string $n) => (new CommunityRequest(['author_name' => $n]))->publicName();

        $this->assertSame('Ahmed M.', $name('Ahmed Mohamed Ali'));
        $this->assertSame('سارة ن.', $name('سارة ناصر'));
        $this->assertSame('Ahmed', $name('Ahmed'));
        foreach ([null, 'SPEEDA', 'S p e e d a', 'Admin Team', 'me@x.com', '6135550123', 'سبيدا'] as $bad) {
            $this->assertSame(__('requests.anonymous'), $name($bad), (string) $bad);
        }
    }

    public function test_contact_details_in_the_text_are_masked_but_dates_and_prices_are_not(): void
    {
        foreach (['613-555-0123', '(613) 555 0123', '+16135550123', '٦١٣٥٥٥٠١٢٣', '۶۱۳۵۵۵۰۱۲۳', 'a.b@mail.co', 'a @ mail . com'] as $contact) {
            $this->assertSame('call •••, ok', ContactText::mask("call {$contact}, ok"), $contact);
            $this->assertTrue(ContactText::containsContact("call {$contact}"), $contact);
        }

        foreach (['613/555/0123', '613–555–0123', '613_555_0123', '６１３５５５０１２３', 'bit.ly/abc', 'evil.xyz/login'] as $contact) {
            $this->assertSame('call •••, ok', ContactText::mask("call {$contact}, ok"), $contact);
        }
        foreach (['2026-12-25 10:00', '25/12/2026 at 10', '24/7, 100/150 dollars', 'plumbing and/or heating'] as $fine) {
            $this->assertFalse(ContactText::containsContact("on {$fine} ok"), $fine);
        }

        $this->assertSame('on 2026-12-25 for $1500', ContactText::mask('on 2026-12-25 for $1500'));
        $this->assertFalse(ContactText::containsContact('on 2026-12-25 for $1500, 2 rooms. Thanks'));
        foreach (['https://x.y/z', 'www.site.fr', 'Mysite.ca', 'wa.me/1613'] as $link) {
            $this->assertTrue(ContactText::containsContact("see {$link} now"), $link);
        }
    }

    public function test_only_a_real_question_with_a_real_answer_is_indexable(): void
    {
        $long = str_repeat('كلام ', 40);
        $request = CommunityRequest::factory()->approved()->create(['body' => $long]);
        $reply = CommunityRequestReply::factory()->approved()->create(['community_request_id' => $request->id, 'body' => $long]);

        $this->assertSame(1, CommunityRequest::indexable()->count());

        $reply->update(['body' => 'short']);
        $this->assertSame(0, CommunityRequest::indexable()->count(), 'short reply');

        $reply->update(['body' => $long]);
        $request->update(['body' => 'short']);
        $this->assertSame(0, CommunityRequest::indexable()->count(), 'short request');

        $request->update(['body' => $long]);
        $reply->update(['status' => 'pending']);
        $this->assertSame(0, CommunityRequest::indexable()->count(), 'reply not approved');

        $reply->update(['status' => 'approved']);
        $reply->serviceProvider->update(['is_active' => false]);
        $this->assertSame(0, CommunityRequest::indexable()->count(), 'provider hidden');
    }
}
