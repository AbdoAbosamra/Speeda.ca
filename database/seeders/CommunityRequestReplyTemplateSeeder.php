<?php

namespace Database\Seeders;

use App\Models\CommunityRequestReplyTemplate;
use Illuminate\Database\Seeder;

/**
 * Ready-made provider replies to community requests. Providers pick one of
 * these instead of writing their own text; the admin manages them afterwards.
 */
class CommunityRequestReplyTemplateSeeder extends Seeder
{
    /** @var array<int, array{ar: string, en: string, fr: string}> */
    public const TEMPLATES = [
        [
            'ar' => 'أنا متاح لهذا العمل. يمكنني الزيارة وتقديم عرض سعر مجاني خلال 24 ساعة.',
            'en' => 'I am available for this job. I can visit and give a free quote within 24 hours.',
            'fr' => 'Je suis disponible pour ce travail. Je peux me déplacer et donner un devis gratuit sous 24 heures.',
        ],
        [
            'ar' => 'لدي خبرة طويلة في هذا المجال، وأعمل بشكل مرخّص ومؤمَّن. أرسل تفاصيل العنوان والوقت المناسب وسأؤكد لك الموعد.',
            'en' => 'I have years of experience in this field and I am licensed and insured. Send the address details and a suitable time and I will confirm the appointment.',
            'fr' => 'J’ai plusieurs années d’expérience dans ce domaine et je suis licencié et assuré. Envoyez les détails de l’adresse et un moment qui vous convient et je confirmerai le rendez-vous.',
        ],
        [
            'ar' => 'أستطيع البدء فوراً بسعر عادل وبدون رسوم خفية. أخبرني بحجم العمل المطلوب.',
            'en' => 'I can start right away at a fair price with no hidden fees. Tell me the size of the job needed.',
            'fr' => 'Je peux commencer immédiatement à un prix juste sans frais cachés. Dites-moi l’ampleur des travaux.',
        ],
        [
            'ar' => 'أعمل في المساء وعطلة نهاية الأسبوع، ويمكنني ترتيب موعد يناسبك.',
            'en' => 'I work evenings and weekends, and I can arrange a time that suits you.',
            'fr' => 'Je travaille les soirs et les fins de semaine, et je peux organiser un moment qui vous convient.',
        ],
        [
            'ar' => 'أقدّم معاينة مجانية في الموقع قبل بدء العمل، وبعدها عرض سعر واضح ومكتوب.',
            'en' => 'I offer a free on-site assessment before starting, followed by a clear written quote.',
            'fr' => 'J’offre une évaluation gratuite sur place avant de commencer, suivie d’un devis clair et écrit.',
        ],
        [
            'ar' => 'أضمن جودة العمل، وأشرح لك الخطوات والتكلفة قبل أن أبدأ.',
            'en' => 'I stand behind the quality of my work and I explain the steps and cost before I start.',
            'fr' => 'Je garantis la qualité de mon travail et j’explique les étapes et le coût avant de commencer.',
        ],
        [
            'ar' => 'هذا النوع من الأعمال ضمن تخصصي. أرسل لي صوراً أو وصفاً إضافياً إن أمكن.',
            'en' => 'This kind of work is my specialty. Send me photos or a little more detail if you can.',
            'fr' => 'Ce type de travaux est ma spécialité. Envoyez-moi des photos ou un peu plus de détails si possible.',
        ],
        [
            'ar' => 'أنا قريب من منطقتك ويمكنني المرور اليوم أو غداً لتقييم العمل.',
            'en' => 'I am close to your area and can stop by today or tomorrow to assess the job.',
            'fr' => 'Je suis près de votre secteur et je peux passer aujourd’hui ou demain pour évaluer les travaux.',
        ],
    ];

    public function run(): void
    {
        foreach (self::TEMPLATES as $index => $template) {
            CommunityRequestReplyTemplate::updateOrCreate(
                ['body_en' => $template['en']],
                [
                    'body_ar' => $template['ar'],
                    'body_fr' => $template['fr'],
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ]
            );
        }

        $this->command?->info('   ✅ Reply templates: ' . count(self::TEMPLATES));
    }
}
