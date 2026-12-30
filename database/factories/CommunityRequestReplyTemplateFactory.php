<?php

namespace Database\Factories;

use App\Models\CommunityRequestReplyTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

class CommunityRequestReplyTemplateFactory extends Factory
{
    protected $model = CommunityRequestReplyTemplate::class;

    public function definition(): array
    {
        return [
            'body_ar' => 'أنا متاح لهذا العمل ويمكنني تقديم عرض سعر مجاني.',
            'body_en' => 'I am available for this job and can give a free quote.',
            'body_fr' => 'Je suis disponible pour ce travail et peux donner un devis gratuit.',
            'is_active' => true,
            'sort_order' => 1,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
