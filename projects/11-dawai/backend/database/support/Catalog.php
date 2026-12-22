<?php

namespace Database\Support;

use App\Enums\MedicineForm;

/**
 * Real, common active ingredients (generic names are not trademarks) with typical strengths and forms.
 * Brand names are INVENTED by combining syllables — no real product names.
 */
final class Catalog
{
    /** name, name_ar, [[strength, form, chronic, rx], ...] */
    public const INGREDIENTS = [
        ['Paracetamol', 'باراسيتامول', [['500 mg', 'tablet', false, false], ['250 mg/5 ml', 'syrup', false, false], ['125 mg', 'suppository', false, false], ['1 g', 'tablet', false, false]]],
        ['Ibuprofen', 'إيبوبروفين', [['400 mg', 'tablet', false, false], ['200 mg', 'tablet', false, false], ['100 mg/5 ml', 'suspension', false, false]]],
        ['Amoxicillin', 'أموكسيسيلين', [['500 mg', 'capsule', false, true], ['250 mg/5 ml', 'suspension', false, true], ['1 g', 'tablet', false, true]]],
        ['Amoxicillin/Clavulanate', 'أموكسيسيلين/كلافولانات', [['625 mg', 'tablet', false, true], ['1 g', 'tablet', false, true], ['457 mg/5 ml', 'suspension', false, true]]],
        ['Azithromycin', 'أزيثرومايسين', [['500 mg', 'tablet', false, true], ['200 mg/5 ml', 'suspension', false, true]]],
        ['Cefuroxime', 'سيفوروكسيم', [['500 mg', 'tablet', false, true], ['250 mg', 'tablet', false, true]]],
        ['Ciprofloxacin', 'سيبروفلوكساسين', [['500 mg', 'tablet', false, true]]],
        ['Metformin', 'ميتفورمين', [['500 mg', 'tablet', true, true], ['850 mg', 'tablet', true, true], ['1000 mg', 'tablet', true, true]]],
        ['Gliclazide', 'جليكلازيد', [['80 mg', 'tablet', true, true], ['30 mg', 'tablet', true, true]]],
        ['Insulin Glargine', 'إنسولين جلارجين', [['100 IU/ml', 'injection', true, true]]],
        ['Amlodipine', 'أملوديبين', [['5 mg', 'tablet', true, true], ['10 mg', 'tablet', true, true]]],
        ['Enalapril', 'إينالابريل', [['10 mg', 'tablet', true, true], ['20 mg', 'tablet', true, true]]],
        ['Losartan', 'لوسارتان', [['50 mg', 'tablet', true, true], ['100 mg', 'tablet', true, true]]],
        ['Bisoprolol', 'بيسوبرولول', [['5 mg', 'tablet', true, true], ['2.5 mg', 'tablet', true, true]]],
        ['Atorvastatin', 'أتورفاستاتين', [['20 mg', 'tablet', true, true], ['40 mg', 'tablet', true, true]]],
        ['Simvastatin', 'سيمفاستاتين', [['20 mg', 'tablet', true, true]]],
        ['Aspirin', 'أسبرين', [['100 mg', 'tablet', true, false], ['81 mg', 'tablet', true, false]]],
        ['Clopidogrel', 'كلوبيدوقريل', [['75 mg', 'tablet', true, true]]],
        ['Furosemide', 'فوروسيمايد', [['40 mg', 'tablet', true, true]]],
        ['Levothyroxine', 'ليفوثيروكسين', [['50 mcg', 'tablet', true, true], ['100 mcg', 'tablet', true, true]]],
        ['Omeprazole', 'أوميبرازول', [['20 mg', 'capsule', false, false], ['40 mg', 'capsule', false, true]]],
        ['Esomeprazole', 'إيسوميبرازول', [['40 mg', 'tablet', false, true], ['20 mg', 'tablet', false, true]]],
        ['Famotidine', 'فاموتيدين', [['20 mg', 'tablet', false, false], ['40 mg', 'tablet', false, false]]],
        ['Salbutamol', 'سالبيوتامول', [['100 mcg', 'inhaler', true, true], ['2 mg/5 ml', 'syrup', false, true]]],
        ['Budesonide/Formoterol', 'بوديزونيد/فورموتيرول', [['160/4.5 mcg', 'inhaler', true, true]]],
        ['Montelukast', 'مونتيلوكاست', [['10 mg', 'tablet', true, true], ['5 mg', 'tablet', true, true]]],
        ['Cetirizine', 'سيتيريزين', [['10 mg', 'tablet', false, false], ['5 mg/5 ml', 'syrup', false, false]]],
        ['Loratadine', 'لوراتادين', [['10 mg', 'tablet', false, false]]],
        ['Diclofenac', 'ديكلوفيناك', [['50 mg', 'tablet', false, false], ['1 %', 'cream', false, false], ['75 mg/3 ml', 'injection', false, true]]],
        ['Metronidazole', 'ميترونيدازول', [['500 mg', 'tablet', false, true], ['200 mg/5 ml', 'suspension', false, true]]],
        ['Oral Rehydration Salts', 'أملاح الإماهة الفموية', [['20.5 g', 'sachet', false, false]]],
        ['Zinc Sulfate', 'كبريتات الزنك', [['20 mg', 'tablet', false, false]]],
        ['Ferrous Sulfate', 'كبريتات الحديد', [['200 mg', 'tablet', false, false], ['125 mg/ml', 'drops', false, false]]],
        ['Folic Acid', 'حمض الفوليك', [['5 mg', 'tablet', false, false]]],
        ['Vitamin D3', 'فيتامين د3', [['1000 IU', 'capsule', false, false], ['400 IU/ml', 'drops', false, false]]],
        ['Carbamazepine', 'كاربامازيبين', [['200 mg', 'tablet', true, true]]],
        ['Valproate', 'فالبروات', [['500 mg', 'tablet', true, true], ['200 mg/5 ml', 'syrup', true, true]]],
        ['Prednisolone', 'بريدنيزولون', [['5 mg', 'tablet', false, true], ['15 mg/5 ml', 'syrup', false, true]]],
        ['Hydrocortisone', 'هيدروكورتيزون', [['1 %', 'cream', false, false]]],
        ['Clotrimazole', 'كلوتريمازول', [['1 %', 'cream', false, false]]],
        ['Fusidic Acid', 'حمض الفيوسيديك', [['2 %', 'cream', false, false]]],
        ['Chloramphenicol', 'كلورامفينيكول', [['0.5 %', 'drops', false, true]]],
        ['Domperidone', 'دومبيريدون', [['10 mg', 'tablet', false, false]]],
        ['Hyoscine Butylbromide', 'هيوسين بيوتيل بروميد', [['10 mg', 'tablet', false, false]]],
        ['Loperamide', 'لوبيراميد', [['2 mg', 'capsule', false, false]]],
    ];

    private const PRE = ['بارا', 'أمو', 'ميتا', 'لو', 'سي', 'زي', 'نو', 'فا', 'ري', 'كا', 'دو', 'تي', 'جا', 'سو', 'ما', 'لي', 'بي', 'هيا', 'رو', 'كو'];

    private const MID = ['فين', 'سال', 'ترا', 'دين', 'لار', 'مكس', 'زول', 'بال', 'نار', 'كور', 'تيك', 'فلو', 'مين', 'سان', 'ريد'];

    private const SUF = ['ول', 'كس', 'ين', 'ان', 'ون', 'يت', 'ال', 'ام', 'وكس', 'يل'];

    private const PRE_EN = ['Para', 'Amo', 'Meta', 'Lo', 'Si', 'Zi', 'No', 'Fa', 'Ri', 'Ka', 'Do', 'Ti', 'Ja', 'So', 'Ma', 'Li', 'Bi', 'Hya', 'Ro', 'Ko'];

    private const MID_EN = ['fin', 'sal', 'tra', 'din', 'lar', 'mex', 'zol', 'bal', 'nar', 'kor', 'tek', 'flo', 'min', 'san', 'red'];

    private const SUF_EN = ['ol', 'x', 'in', 'an', 'on', 'it', 'al', 'am', 'ox', 'il'];

    /** Deterministic invented brand name #$i (ar, en). @return array{0:string,1:string} */
    public static function brand(int $i): array
    {
        $a = $i % 20;
        $b = intdiv($i, 20) % 15;
        $c = intdiv($i, 300) % 10 + ($i * 7) % 10;
        $c %= 10;

        return [self::PRE[$a].self::MID[$b].self::SUF[$c], self::PRE_EN[$a].self::MID_EN[$b].self::SUF_EN[$c]];
    }

    public static function packSize(string $form): string
    {
        return match (MedicineForm::from($form)) {
            MedicineForm::Tablet => fake()->randomElement(['10', '20', '30']).' قرص',
            MedicineForm::Capsule => fake()->randomElement(['14', '20', '28']).' كبسولة',
            MedicineForm::Syrup, MedicineForm::Suspension => fake()->randomElement(['60', '100', '120']).' مل',
            MedicineForm::Injection => fake()->randomElement(['1', '5']).' أمبولة/قلم',
            MedicineForm::Cream => fake()->randomElement(['15', '30']).' غ',
            MedicineForm::Drops => fake()->randomElement(['10', '15', '30']).' مل',
            MedicineForm::Inhaler => '200 بخة',
            MedicineForm::Suppository => '10 تحاميل',
            MedicineForm::Sachet => '10 أكياس',
        };
    }

    /** EAN-13 in the 200–299 "in-store" range (never a real product). */
    public static function ean13(int $i): string
    {
        $base = '2'.str_pad((string) (100000000 + $i * 37), 11, '0', STR_PAD_LEFT);
        $base = substr($base, 0, 12);
        $sum = 0;
        foreach (str_split($base) as $k => $d) {
            $sum += (int) $d * ($k % 2 === 0 ? 1 : 3);
        }

        return $base.((10 - $sum % 10) % 10);
    }

    /** Fictional districts of a fictional city, with centre coordinates. */
    public const DISTRICTS = [
        'حي الندى' => [31.5210, 34.4450],
        'حي السنابل' => [31.5130, 34.4560],
        'حي البيارة' => [31.5040, 34.4630],
        'حي الكرمة' => [31.4950, 34.4510],
        'حي النخيل' => [31.4870, 34.4400],
        'حي المنارة' => [31.5300, 34.4680],
    ];

    public const PHARMACY_NAMES = ['الشفاء الحديثة', 'البلسم', 'النور', 'الريحان', 'السنابل', 'الأمل', 'الهدى', 'الياسمين', 'المنارة', 'الفجر', 'الواحة', 'الزيتونة'];
}
