<?php

namespace Database\Support;

/**
 * Curated lists of common Arabic / Palestinian-style first and family names.
 * Combinations are random → all seeded people are fictional.
 */
final class ArabicNames
{
    public const MALE = ['محمد', 'أحمد', 'يوسف', 'عمر', 'خالد', 'إبراهيم', 'حسن', 'علي', 'مصطفى', 'سامي', 'كريم', 'آدم', 'زياد', 'مالك', 'ياسين', 'أنس', 'بلال', 'طارق', 'هشام', 'نادر', 'وسيم', 'رامي', 'فادي', 'جود', 'تامر'];

    public const FEMALE = ['مريم', 'فاطمة', 'سارة', 'نور', 'هدى', 'آية', 'ريم', 'لين', 'جنى', 'سلمى', 'رهف', 'دانة', 'ملك', 'تالا', 'شهد', 'ياسمين', 'أسماء', 'إسراء', 'هالة', 'رنا', 'منى', 'سماح', 'وفاء', 'أمل', 'عبير'];

    public const FAMILY = ['الحلبي', 'النجار', 'الشريف', 'العطار', 'الخطيب', 'البنا', 'السقا', 'الحداد', 'الزين', 'الشامي', 'المصري', 'الطويل', 'الفرا', 'القاضي', 'الكحلوت', 'المدهون', 'العمصي', 'الدلو', 'الرنتيسي', 'أبو شمالة', 'أبو ريالة', 'الهندي', 'السويركي', 'حمدان', 'شعث'];

    public const REGIONS = ['غزة - الرمال', 'غزة - الشجاعية', 'غزة - الزيتون', 'جباليا', 'بيت لاهيا', 'دير البلح', 'النصيرات', 'خانيونس', 'رفح', 'المغازي'];

    public static function first(?string $gender = null): string
    {
        $gender ??= random_int(0, 1) ? 'male' : 'female';

        return self::pick($gender === 'male' ? self::MALE : self::FEMALE);
    }

    public static function family(): string
    {
        return self::pick(self::FAMILY);
    }

    public static function person(?string $gender = null): string
    {
        return self::first($gender).' '.self::family();
    }

    /** Four-part Arabic name: first + father + grandfather + family. */
    public static function full(string $gender, ?string $family = null): string
    {
        return self::first($gender).' '.self::pick(self::MALE).' '.self::pick(self::MALE).' '.($family ?? self::family());
    }

    public static function region(): string
    {
        return self::pick(self::REGIONS);
    }

    /** @param list<string> $list */
    private static function pick(array $list): string
    {
        return $list[array_rand($list)];
    }
}
