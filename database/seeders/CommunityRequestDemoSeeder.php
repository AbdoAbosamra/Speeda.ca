<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\CommunityRequest;
use App\Models\CommunityRequestReply;
use App\Models\CommunityRequestReplyTemplate;
use App\Models\Location;
use App\Models\ServiceProvider;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Demo data for the community requests feature so it can be tried locally:
 * demo providers, requests in every status and replies picked from the
 * ready-made templates. Run after CategorySeeder & LocationSeeder (or let it
 * seed them itself). Safe to run more than once.
 */
class CommunityRequestDemoSeeder extends Seeder
{
    /** @var array<int, array{locale: string, category: int, location: int, status: string, body: string, author: string}> */
    private const REQUESTS = [
        [
            'locale' => 'en', 'category' => 0, 'location' => 0, 'status' => 'approved', 'author' => 'Sarah Mitchell',
            'body' => 'My kitchen faucet is dripping all day and the sink under it is wet. I need a plumber to check it this week, preferably in the evening.',
        ],
        [
            'locale' => 'ar', 'category' => 0, 'location' => 1, 'status' => 'approved', 'author' => 'أحمد الشمري',
            'body' => 'تسريب ماء تحت حوض المطبخ منذ يومين، والماء يصل إلى الأرضية. أحتاج سباكاً يزورني هذا الأسبوع في المساء.',
        ],
        [
            'locale' => 'fr', 'category' => 1, 'location' => 2, 'status' => 'approved', 'author' => 'Camille Roy',
            'body' => 'Ma prise de courant dans le salon ne fonctionne plus depuis hier soir. J’ai besoin d’un électricien cette semaine.',
        ],
        [
            'locale' => 'en', 'category' => 2, 'location' => 0, 'status' => 'approved', 'author' => 'Daniel Cooper',
            'body' => 'I need to repaint two bedrooms before the end of the month. The walls are in good shape, just old paint.',
        ],
        [
            'locale' => 'ar', 'category' => 3, 'location' => 1, 'status' => 'approved', 'author' => 'منى العتيبي',
            'body' => 'أريد تنظيفاً عميقاً للشقة قبل الانتقال: مطبخ وحمامان وغرفتان، وأفضل يوم السبت صباحاً.',
        ],
        [
            'locale' => 'fr', 'category' => 2, 'location' => 2, 'status' => 'approved', 'author' => 'Luc Tremblay',
            'body' => 'Je cherche un menuisier pour réparer une porte de placard et poser deux étagères dans le bureau.',
        ],
        [
            'locale' => 'en', 'category' => 0, 'location' => 3, 'status' => 'pending', 'author' => 'Kevin Brown',
            'body' => 'The bathroom drain is slow and there is a bad smell. Looking for a plumber who can come tomorrow morning.',
        ],
        [
            'locale' => 'ar', 'category' => 1, 'location' => 3, 'status' => 'pending', 'author' => 'خالد الحربي',
            'body' => 'أحتاج تركيب مكيف هواء جديد في غرفة النوم قبل الصيف مع صيانة المكيف القديم.',
        ],
        [
            'locale' => 'fr', 'category' => 3, 'location' => 0, 'status' => 'closed', 'author' => 'Élise Gagnon',
            'body' => 'Le jardin est envahi par les mauvaises herbes et une haie doit être taillée avant les visites.',
        ],
        [
            'locale' => 'en', 'category' => 1, 'location' => 2, 'status' => 'rejected', 'author' => 'Mark Wilson',
            'body' => 'Need someone to look at the wiring in my garage, it keeps tripping the breaker every night.',
        ],
    ];

    public function run(): void
    {
        $this->ensureBaseData();

        $categories = Category::where('is_active', true)->where('is_section', false)->orderBy('id')->limit(4)->get();
        $locations = Location::where('is_active', true)->whereNotNull('city')->orderBy('id')->limit(4)->get();

        if ($categories->isEmpty() || $locations->isEmpty()) {
            $this->command?->warn('No categories or locations found — skipping community request demo data.');

            return;
        }

        $this->call(CommunityRequestReplyTemplateSeeder::class);
        $templates = CommunityRequestReplyTemplate::active()->ordered()->get();
        $adminId = User::where('role', 'admin')->value('id');
        $providers = $this->demoProviders($categories, $locations);

        $createdRequests = 0;
        $createdReplies = 0;
        $templatesCount = max(1, $templates->count());

        foreach (self::REQUESTS as $index => $data) {
            $category = $categories[$data['category'] % $categories->count()];
            $location = $locations[$data['location'] % $locations->count()];
            $email = 'demo-client-' . ($index + 1) . '@speeda.test';

            $attributes = match ($data['status']) {
                'pending' => [
                    'status' => CommunityRequest::STATUS_PENDING,
                    'reviewed_by' => null, 'reviewed_at' => null, 'closes_at' => null,
                    'closed_at' => null, 'closed_by' => null,
                ],
                'rejected' => [
                    'status' => CommunityRequest::STATUS_REJECTED,
                    'rejection_reason' => 'Please add the city and the type of service you need.',
                    'reviewed_by' => $adminId, 'reviewed_at' => now()->subDays(2), 'closes_at' => null,
                    'closed_at' => null, 'closed_by' => null,
                ],
                'closed' => [
                    'status' => CommunityRequest::STATUS_CLOSED,
                    'reviewed_by' => $adminId, 'reviewed_at' => now()->subDays(20),
                    'closes_at' => now()->subDays(3), 'closed_at' => now()->subDays(3), 'closed_by' => 'customer',
                ],
                default => [
                    'status' => CommunityRequest::STATUS_APPROVED,
                    'reviewed_by' => $adminId, 'reviewed_at' => now()->subDays(1),
                    'closes_at' => now()->addDays(CommunityRequest::OPEN_DAYS),
                    'closed_at' => null, 'closed_by' => null,
                ],
            };

            $request = CommunityRequest::firstOrCreate(
                ['body' => $data['body'], 'location_id' => $location->id],
                $attributes + [
                    'author_name' => $data['author'],
                    'email' => $email,
                    'locale' => $data['locale'],
                    'category_id' => $category->id,
                ]
            );
            $createdRequests += $request->wasRecentlyCreated ? 1 : 0;

            if (! in_array($request->status, [CommunityRequest::STATUS_APPROVED, CommunityRequest::STATUS_CLOSED], true)) {
                continue;
            }

            // Enough matching providers (same service and city) to appear in "Requests for you".
            $matching = $providers
                ->filter(fn (ServiceProvider $provider) => (int) $provider->category_id === (int) $category->id)
                ->concat($providers->filter(fn (ServiceProvider $provider) => (int) $provider->location_id === (int) $location->id))
                ->unique('id')
                ->take(3);

            $firstReplyAt = null;
            foreach ($matching as $offset => $provider) {
                $template = $templates[($index * 2 + $offset) % $templatesCount] ?? null;
                if (! $template) {
                    break;
                }

                $body = $template->bodyFor($request->locale);
                $reply = CommunityRequestReply::firstOrCreate(
                    [
                        'community_request_id' => $request->id,
                        'service_provider_id' => $provider->id,
                    ],
                    [
                        'community_request_reply_template_id' => $template->id,
                        'body' => $body,
                        'status' => CommunityRequestReply::STATUS_APPROVED,
                        'reviewed_at' => now()->subHours(12),
                    ]
                );
                $createdReplies += $reply->wasRecentlyCreated ? 1 : 0;

                if (! $firstReplyAt) {
                    $firstReplyAt = $reply->created_at ?? now();
                }
            }

            if ($firstReplyAt && ! $request->first_reply_at) {
                $request->update(['first_reply_at' => $firstReplyAt]);
            }
        }

        $this->command?->info('   ✅ Community requests demo: ' . $createdRequests . ' new request(s), ' . $createdReplies . ' new reply(ies)');
    }

    private function ensureBaseData(): void
    {
        if (Category::count() === 0) {
            $this->call([CategorySeeder::class, SafeCategoryUpdateSeeder::class]);
        }
        if (Location::count() === 0) {
            $this->call(LocationSeeder::class);
        }
    }

    /**
     * Eight active demo providers spread over the first few categories and
     * cities, so every demo request has matching providers to show it to.
     *
     * @return \Illuminate\Support\Collection<int, ServiceProvider>
     */
    private function demoProviders($categories, $locations)
    {
        $providers = collect();

        for ($i = 1; $i <= 8; $i++) {
            $user = User::firstOrCreate(
                ['email' => "demo-provider-{$i}@speeda.test"],
                [
                    'name' => 'Demo Provider ' . $i,
                    'password' => Hash::make('password'),
                    'role' => 'service_provider',
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            $provider = ServiceProvider::where('user_id', $user->id)->first();
            if (! $provider) {
                $provider = ServiceProvider::factory()->complete()
                    ->forUser($user->id)
                    ->forCategory($categories[($i - 1) % $categories->count()]->id)
                    ->forLocation($locations[($i - 1) % $locations->count()]->id)
                    ->create(['is_active' => true]);
            }

            $providers->push($provider);
        }

        return $providers;
    }
}
