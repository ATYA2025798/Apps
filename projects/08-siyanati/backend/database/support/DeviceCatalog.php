<?php

namespace Database\Support;

/** Common phone models in local shops + part templates (seed data only; prices in agorot). */
final class DeviceCatalog
{
    /** brand => models */
    public const MODELS = [
        'Samsung' => ['Galaxy A14', 'Galaxy A24', 'Galaxy A34', 'Galaxy A54', 'Galaxy S21', 'Galaxy S23', 'Galaxy Note 20'],
        'Apple' => ['iPhone 11', 'iPhone 12', 'iPhone 13', 'iPhone 14', 'iPhone XR'],
        'Xiaomi' => ['Redmi Note 11', 'Redmi Note 12', 'Redmi 12C', 'Poco X5'],
        'Oppo' => ['A57', 'A78', 'Reno 8'],
        'Huawei' => ['Nova 9', 'Y9 Prime', 'P30 Lite'],
        'Realme' => ['C55', 'C33', '10 Pro'],
        'Infinix' => ['Hot 30', 'Note 30', 'Smart 7'],
        'Tecno' => ['Spark 10', 'Camon 20', 'Pop 7'],
    ];

    public const TABLETS = ['Samsung' => ['Galaxy Tab A8', 'Galaxy Tab S6 Lite'], 'Apple' => ['iPad 9', 'iPad Air 4'], 'Huawei' => ['MatePad T10']];

    public const LAPTOPS = ['HP' => ['ProBook 450', 'Pavilion 15'], 'Lenovo' => ['IdeaPad 3', 'ThinkPad E14'], 'Dell' => ['Inspiron 15', 'Latitude 5420']];

    public const COLORS = ['أسود', 'أبيض', 'أزرق', 'رمادي', 'ذهبي', 'أخضر', 'بنفسجي', 'فضي'];

    /** part kind (ar) => [cost range, margin %] */
    public const PART_KINDS = [
        'شاشة' => [9000, 45000, 45],
        'بطارية' => [2500, 9000, 60],
        'منفذ شحن' => [800, 3000, 120],
        'غطاء خلفي' => [1500, 6000, 80],
        'كاميرا خلفية' => [3000, 15000, 55],
        'سماعة' => [600, 2500, 120],
    ];

    /** Common problems as customers describe them. */
    public const PROBLEMS = [
        'الشاشة مكسورة بعد سقوط الجهاز', 'البطارية تفرغ بسرعة ويطفئ لوحده', 'لا يشحن إلا بزاوية معينة',
        'دخلت عليه مياه وصار يعلق', 'الكاميرا الخلفية تعطي صورة ضبابية', 'الصوت منخفض جداً في المكالمات',
        'اللمس لا يستجيب في جزء من الشاشة', 'الغطاء الخلفي مكسور', 'الجهاز لا يقلع ويبقى على الشعار',
        'نسي الزبون رمز القفل ويريد فرمتة', 'زر التشغيل لا يعمل', 'الميكروفون لا يعمل في المكالمات',
        'الشبكة تنقطع باستمرار', 'سخونة زائدة أثناء الشحن',
    ];

    public const ACCESSORIES = ['شاحن', 'كابل', 'غطاء حماية', 'شريحة SIM', 'بطاقة ذاكرة', 'سماعات', 'علبة الجهاز'];

    /** Luhn-valid fictional IMEI with a test TAC prefix (35-xxxxxx). */
    public static function imei(): string
    {
        $body = '35'.str_pad((string) random_int(0, 999999999999), 12, '0', STR_PAD_LEFT);
        $sum = 0;
        foreach (str_split(strrev($body)) as $i => $d) {
            $n = (int) $d;
            if ($i % 2 === 0) {
                $n *= 2;
                $n = $n > 9 ? $n - 9 : $n;
            }
            $sum += $n;
        }

        return $body.((10 - $sum % 10) % 10);
    }
}
