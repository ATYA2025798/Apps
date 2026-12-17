<?php

use App\Actions\Stock\RecordPurchase;
use App\Enums\Currency;
use App\Support\Ean13;
use App\Support\Money;
use App\Support\Qty;
use App\Support\SimpleXlsx;

it('computes EAN-13 check digits and validates codes', function () {
    expect(Ean13::checkDigit('629104150021'))->toBe(3)
        ->and(Ean13::make('400638133393'))->toBe('4006381333931')
        ->and(Ean13::isValid('4006381333931'))->toBeTrue()
        ->and(Ean13::isValid('4006381333932'))->toBeFalse()
        ->and(Ean13::isValid('12345'))->toBeFalse()
        ->and(Ean13::isValid(null))->toBeFalse();
});

it('encodes EAN-13 as 95 modules with guard bars and renders an SVG', function () {
    $bits = Ean13::pattern('4006381333931');
    expect(strlen($bits))->toBe(95)
        ->and(substr($bits, 0, 3))->toBe('101')
        ->and(substr($bits, 45, 5))->toBe('01010')
        ->and(substr($bits, -3))->toBe('101');
    expect(Ean13::svg('4006381333931'))->toStartWith('<svg')->toContain('4006381333931');
    expect(fn () => Ean13::pattern('4006381333932'))->toThrow(InvalidArgumentException::class);
});

it('does money in integer agorot with half-up rounding', function () {
    expect(Money::parse('12.5'))->toBe(1250)
        ->and(Money::parse('0.05'))->toBe(5)
        ->and(Money::parse('7'))->toBe(700)
        ->and(Money::lineTotal(1250, 800))->toBe(1000)   // 1.25 kg × 8.00 ₪
        ->and(Money::lineTotal(333, 999))->toBe(333)     // 0.333 × 9.99 = 3.3267 → 3.33
        ->and(Money::toIlsMinor(1000, Currency::USD, '3.65'))->toBe(3650)
        ->and(Money::toIlsMinor(1, Currency::USD, '3.655'))->toBe(4)
        ->and(Money::toIlsMinor(500, Currency::ILS, '9'))->toBe(500);
});

it('handles weighed quantities exactly as thousandths', function () {
    expect(Qty::toMilli('1.25'))->toBe(1250)
        ->and(Qty::toMilli('-0.5'))->toBe(-500)
        ->and(Qty::fromMilli(1250))->toBe('1.250')
        ->and(Qty::display('3.000'))->toBe('3');
});

it('computes the weighted average purchase cost', function () {
    // 10 in stock at 5.00, buy 30 at 6.00 → (50+180)/40 = 5.75
    expect(RecordPurchase::averageCost(10_000, 500, 30_000, 600))->toBe(575)
        ->and(RecordPurchase::averageCost(0, 500, 5_000, 700))->toBe(700)
        ->and(RecordPurchase::averageCost(-2_000, 500, 5_000, 700))->toBe(700);
});

it('writes a valid xlsx workbook with RTL sheets', function () {
    $path = (new SimpleXlsx)->sheet('ملخص', [['البند', 'القيمة'], ['المبيعات', 1234.5]])->save(sys_get_temp_dir().'/t.xlsx');
    $zip = new ZipArchive;
    expect($zip->open($path))->toBeTrue();
    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    expect($sheet)->toContain('rightToLeft="1"')->toContain('المبيعات')->toContain('<v>1234.5</v>')
        ->and($zip->getFromName('xl/workbook.xml'))->toContain('ملخص');
    $zip->close();
});
