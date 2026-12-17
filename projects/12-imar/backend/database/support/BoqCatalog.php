<?php

namespace Database\Support;

/**
 * 60 bill-of-quantities items with indicative unit prices in USD cents (illustrative only — each partner
 * maintains its own prices in the dashboard). RB-01 is the rebuild template used for "total" damage.
 */
final class BoqCatalog
{
    /** @return list<array{0:string,1:string,2:string,3:string,4:string,5:int}> code, category, ar, en, unit, price */
    public static function items(): array
    {
        return [
            ['RB-01', 'rebuild', 'إعادة بناء وحدة سكنية كاملة (هيكل وتشطيب متوسط)', 'Full rebuild of a housing unit (frame + standard finish)', 'm2', 32000],
            ['RB-02', 'rebuild', 'إزالة ركام وحدة مهدمة ونقله', 'Rubble removal and haulage for a destroyed unit', 'm3', 1800],
            ['RB-03', 'rebuild', 'تقييم إنشائي تفصيلي من مهندس مختص', 'Detailed structural assessment by a specialist', 'count', 25000],
            ['ST-01', 'structure', 'صب أعمدة خرسانية مسلحة', 'Cast reinforced concrete columns', 'm3', 42000],
            ['ST-02', 'structure', 'صب جسور خرسانية مسلحة', 'Cast reinforced concrete beams', 'm3', 40000],
            ['ST-03', 'structure', 'صب سقف خرساني (بلاطة)', 'Cast concrete roof slab', 'm2', 6500],
            ['ST-04', 'structure', 'تدعيم عمود متضرر بالتغليف الخرساني', 'Jacketing of a damaged column', 'count', 38000],
            ['ST-05', 'structure', 'حقن شقوق إنشائية بالإيبوكسي', 'Epoxy injection of structural cracks', 'lm', 4500],
            ['ST-06', 'structure', 'إصلاح درج خرساني', 'Repair of a concrete staircase', 'm2', 5500],
            ['ST-07', 'structure', 'هدم جزئي آمن لعناصر متضررة', 'Safe partial demolition of damaged elements', 'm3', 2500],
            ['MS-01', 'masonry', 'بناء جدار طوب إسمنتي 20 سم', 'Concrete block wall 20 cm', 'm2', 2800],
            ['MS-02', 'masonry', 'بناء جدار طوب إسمنتي 10 سم', 'Concrete block wall 10 cm', 'm2', 2000],
            ['MS-03', 'masonry', 'هدم جدار متصدع وإعادة بنائه', 'Demolish and rebuild a cracked wall', 'm2', 3600],
            ['MS-04', 'masonry', 'ترميم شقوق جدران غير إنشائية', 'Repair of non-structural wall cracks', 'lm', 900],
            ['MS-05', 'masonry', 'سد فتحات في الجدران', 'Closing wall openings', 'm2', 2400],
            ['MS-06', 'masonry', 'بناء سور خارجي', 'External boundary wall', 'lm', 6000],
            ['PL-01', 'plaster', 'قصارة داخلية', 'Internal plaster', 'm2', 900],
            ['PL-02', 'plaster', 'قصارة خارجية', 'External plaster', 'm2', 1200],
            ['PL-03', 'plaster', 'إزالة قصارة متضررة', 'Removal of damaged plaster', 'm2', 300],
            ['PL-04', 'plaster', 'عزل أسطح ضد الرطوبة', 'Roof waterproofing', 'm2', 1500],
            ['FL-01', 'floors', 'بلاط أرضيات سيراميك', 'Ceramic floor tiles', 'm2', 2200],
            ['FL-02', 'floors', 'بلاط أرضيات بورسلان', 'Porcelain floor tiles', 'm2', 3200],
            ['FL-03', 'floors', 'إزالة بلاط متضرر', 'Removal of damaged tiles', 'm2', 400],
            ['FL-04', 'floors', 'طبقة تسوية إسمنتية', 'Cement screed', 'm2', 800],
            ['FL-05', 'floors', 'سيراميك جدران للمطبخ والحمام', 'Wall ceramic for kitchen and bathroom', 'm2', 2400],
            ['DW-01', 'openings', 'باب خارجي حديد', 'Steel entrance door', 'count', 32000],
            ['DW-02', 'openings', 'باب داخلي خشب', 'Internal wooden door', 'count', 14000],
            ['DW-03', 'openings', 'شباك ألمنيوم مع زجاج', 'Aluminium window with glass', 'm2', 9000],
            ['DW-04', 'openings', 'استبدال زجاج مكسور', 'Replace broken glass', 'm2', 3500],
            ['DW-05', 'openings', 'حماية حديد للشبابيك', 'Steel window grilles', 'm2', 4500],
            ['DW-06', 'openings', 'تغطية مؤقتة للفتحات بالنايلون والخشب', 'Temporary sealing-off of openings', 'm2', 600],
            ['PB-01', 'plumbing', 'تمديدات مياه داخلية للوحدة', 'Internal water piping for a unit', 'count', 45000],
            ['PB-02', 'plumbing', 'تمديدات صرف صحي داخلية', 'Internal drainage piping', 'count', 38000],
            ['PB-03', 'plumbing', 'خزان مياه 1 م³ مع تركيب', 'Water tank 1 m³ installed', 'count', 18000],
            ['PB-04', 'plumbing', 'طقم حمام (مرحاض ومغسلة ودش)', 'Bathroom set (WC, basin, shower)', 'count', 42000],
            ['PB-05', 'plumbing', 'مجلى مطبخ مع خلاط', 'Kitchen sink with mixer', 'count', 15000],
            ['PB-06', 'plumbing', 'سخان مياه شمسي', 'Solar water heater', 'count', 60000],
            ['PB-07', 'plumbing', 'إصلاح تسريب أنابيب', 'Pipe leak repair', 'count', 3500],
            ['EL-01', 'electrical', 'تمديدات كهرباء داخلية للوحدة', 'Internal electrical wiring for a unit', 'm2', 1800],
            ['EL-02', 'electrical', 'لوحة توزيع كهرباء مع قواطع', 'Distribution board with breakers', 'count', 22000],
            ['EL-03', 'electrical', 'نقطة إنارة', 'Lighting point', 'count', 2500],
            ['EL-04', 'electrical', 'مقبس كهرباء', 'Power socket', 'count', 1800],
            ['EL-05', 'electrical', 'نظام طاقة شمسية صغير 1 كيلوواط', 'Small solar PV system 1 kW', 'count', 120000],
            ['EL-06', 'electrical', 'تأريض كهربائي', 'Electrical earthing', 'count', 9000],
            ['PT-01', 'painting', 'دهان داخلي (طبقتان)', 'Internal paint (two coats)', 'm2', 450],
            ['PT-02', 'painting', 'دهان خارجي مقاوم للعوامل الجوية', 'Weatherproof external paint', 'm2', 700],
            ['PT-03', 'painting', 'معجون وتجهيز أسطح للدهان', 'Putty and surface preparation', 'm2', 300],
            ['RF-01', 'roof', 'إصلاح بلاطة سقف متشققة', 'Repair of a cracked roof slab', 'm2', 3800],
            ['RF-02', 'roof', 'سقف ألواح معدنية مؤقت', 'Temporary metal-sheet roof', 'm2', 2600],
            ['RF-03', 'roof', 'درابزين سطح', 'Roof parapet / railing', 'lm', 5500],
            ['RF-04', 'roof', 'تصريف مياه أمطار للسطح', 'Roof rainwater drainage', 'count', 8000],
            ['KT-01', 'kitchen', 'خزائن مطبخ سفلية وعلوية', 'Kitchen base and wall cabinets', 'lm', 18000],
            ['KT-02', 'kitchen', 'رخام سطح مطبخ', 'Kitchen worktop', 'lm', 9000],
            ['EX-01', 'external', 'إصلاح مدخل العمارة', 'Repair of the building entrance', 'count', 35000],
            ['EX-02', 'external', 'إصلاح درج مشترك ودرابزين', 'Repair of shared stair and railing', 'm2', 4800],
            ['EX-03', 'external', 'إزالة أنقاض من محيط المبنى', 'Debris clearance around the building', 'm3', 1500],
            ['EX-04', 'external', 'تمديد خط مياه من الشبكة', 'Water connection from the network', 'count', 26000],
            ['SF-01', 'safety', 'دعامات مؤقتة (سقالات تدعيم)', 'Temporary shoring', 'm2', 2200],
            ['SF-02', 'safety', 'تسوير منطقة خطرة', 'Fencing-off a hazardous area', 'lm', 1200],
            ['SF-03', 'safety', 'إزالة عناصر آيلة للسقوط', 'Removal of elements at risk of falling', 'm3', 3000],
        ];
    }

    /** Typical repair lines for a damage level: [code, quantity per m² of the unit (or fixed if count)]. */
    public static function template(string $level): array
    {
        return match ($level) {
            'severe' => [['ST-05', 0.3], ['MS-03', 0.6], ['PL-01', 1.5], ['PL-02', 0.6], ['DW-03', 0.12], ['DW-01', 1], ['EL-01', 1.0], ['PB-01', 1], ['FL-01', 0.8], ['PT-01', 2.0], ['RF-01', 0.4]],
            'partial' => [['MS-04', 0.4], ['PL-01', 0.8], ['DW-04', 0.08], ['DW-02', 2], ['EL-03', 4], ['PB-07', 2], ['FL-03', 0.2], ['FL-01', 0.2], ['PT-01', 1.5]],
            'minor' => [['DW-04', 0.04], ['MS-04', 0.1], ['PT-01', 0.6], ['PB-07', 1]],
            default => [],
        };
    }
}
