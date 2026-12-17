<?php

namespace Database\Factories;

use App\Enums\UpdateType;
use App\Models\Orphan;
use App\Models\OrphanUpdate;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OrphanUpdate> */
class OrphanUpdateFactory extends Factory
{
    public function definition(): array
    {
        $type = fake()->randomElement(UpdateType::cases());

        return [
            'orphan_id' => Orphan::factory(),
            'type' => $type,
            'body' => match ($type) {
                UpdateType::Academic => fake()->randomElement(['نجح في الفصل الأول بمعدل جيد جداً.', 'انتظم في الدروس التعويضية بعد انقطاع.', 'حصل على شهادة تقدير في حفظ القرآن.']),
                UpdateType::Health => fake()->randomElement(['أجرى فحص نظر وتم تأمين نظارة.', 'تعافى من نزلة برد موسمية.', 'تم تطعيمه حسب الجدول.']),
                UpdateType::General => fake()->randomElement(['تم شراء ملابس شتوية من مبلغ الكفالة.', 'انتقلت الأسرة إلى سكن أكثر أماناً.', 'يرسل سلامه وشكره للكافل.']),
            },
            'visible_to_sponsor' => true,
        ];
    }
}
