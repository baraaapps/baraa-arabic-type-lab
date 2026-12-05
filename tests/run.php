<?php
/**
 * اختبارات Baraa Arabic Type Lab — PHP خالص، بدون PHPUnit وبدون شبكة.
 * التشغيل: php tests/run.php
 */
declare(strict_types=1);

require __DIR__ . '/../src/TypeLab.php';

use Baraa\TypeLab\TypeLab;

$passed = 0;
$failed = 0;

function check(bool $cond, string $name): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "✓ {$name}\n";
    } else {
        $failed++;
        echo "✗ {$name}\n";
    }
}

function expectException(callable $fn, string $needle, string $name): void
{
    try {
        $fn();
        check(false, $name . ' (لم يُرمَ استثناء)');
    } catch (\InvalidArgumentException $e) {
        check(str_contains($e->getMessage(), $needle), $name . ' — رسالة عربية');
    }
}

$pairing = ['headingFont' => 'Cairo', 'bodyFont' => 'IBM Plex Sans Arabic', 'baseSize' => 16, 'scaleRatio' => 1.25, 'lineHeight' => 1.7];

// 1) رياضيات المقياس: كل خطوة = السابقة × النسبة
$scale = TypeLab::generateScale($pairing);
$steps = ['xs', 'sm', 'base', 'lg', 'xl', '2xl', '3xl'];
$mathOk = true;
for ($i = 1; $i < count($steps); $i++) {
    $expected = round($scale[$steps[$i - 1]]['size'] * 1.25 * 100) / 100;
    if ($scale[$steps[$i]]['size'] !== $expected) {
        $mathOk = false;
    }
}
check($mathOk, 'رياضيات المقياس: كل خطوة = السابقة × النسبة');
check($scale['base']['size'] === 16.0, 'حجم base = 16');
check($scale['xl']['size'] === 25.0, 'حجم xl = 25');
check($scale['3xl']['size'] === 39.06, 'حجم 3xl = 39.06');
check(count($scale) === 7, 'المقياس يحتوي 7 أحجام');
check($scale['3xl']['lineHeight'] < $scale['base']['lineHeight'], 'الأحجام الكبيرة ارتفاع سطرها أقل');
check($scale['xs']['maxLineLengthCh'] > $scale['3xl']['maxLineLengthCh'], 'الأحجام الصغيرة طول سطرها أطول');

// 2) مخرجات Tailwind تحتوي الخطين
$tw = TypeLab::toTailwindConfig($pairing);
check(str_contains($tw, 'Cairo') && str_contains($tw, 'IBM Plex Sans Arabic'), 'Tailwind يحتوي الخطين');
check(str_contains($tw, "'base': ['16px'"), 'Tailwind يحتوي حجم base');
check(str_contains($tw, 'fontFamily'), 'Tailwind يحتوي fontFamily');

// 3) متغيرات CSS بصيغة صالحة
$css = TypeLab::toCssVariables($pairing);
check(str_starts_with($css, ':root {'), 'CSS يبدأ بـ :root');
check(str_contains($css, '--font-heading: "Cairo"'), 'CSS يحتوي --font-heading');
check(str_contains($css, '--text-base: 16px;'), 'CSS يحتوي --text-base');
check(str_contains($css, '--measure-base: 65ch;'), 'CSS يحتوي --measure-base');
$cssLinesOk = true;
foreach (array_slice(explode("\n", $css), 1, -1) as $line) {
    if (!preg_match('/^\s+--[a-z0-9-]+: .+;$/', $line)) {
        $cssLinesOk = false;
    }
}
check($cssLinesOk, 'كل سطر متغير CSS بصيغة --name: value;');

// 4) JSON فيغما يُحلَّل وبه المجموعتان
$figma = TypeLab::toFigmaVariables($pairing);
$json = json_encode($figma, JSON_UNESCAPED_UNICODE);
$parsed = json_decode($json, true);
check(is_array($parsed) && count($parsed['collections']) === 2, 'Figma به مجموعتان');
check($parsed['collections'][0]['name'] === 'Typography/Headings', 'مجموعة العناوين موجودة');
check($parsed['collections'][1]['name'] === 'Typography/Body', 'مجموعة النص موجودة');
$names = array_column($parsed['variables'], 'name');
check(in_array('font-family/heading', $names, true), 'Figma يحتوي font-family/heading');
check(in_array('font-size/3xl', $names, true), 'Figma يحتوي font-size/3xl');
check(!empty($parsed['collections'][0]['variableIds']) && !empty($parsed['collections'][1]['variableIds']), 'كل مجموعة بها متغيرات');

// 5) رفض نسبة مقياس غير صالحة
expectException(fn() => TypeLab::validatePairing(array_merge($pairing, ['scaleRatio' => 1.0])), 'نسبة المقياس', 'رفض نسبة 1.0');
expectException(fn() => TypeLab::validatePairing(array_merge($pairing, ['scaleRatio' => 1.6])), 'نسبة المقياس', 'رفض نسبة 1.6');
expectException(fn() => TypeLab::validatePairing(array_merge($pairing, ['baseSize' => 13])), 'حجم الخط الأساسي', 'رفض حجم أساسي 13');
expectException(fn() => TypeLab::validatePairing(array_merge($pairing, ['baseSize' => 21])), 'حجم الخط الأساسي', 'رفض حجم أساسي 21');
expectException(fn() => TypeLab::validatePairing(array_merge($pairing, ['lineHeight' => 1.0])), 'ارتفاع السطر', 'رفض ارتفاع سطر 1.0');

// 6) رياضيات التباين: أسود على أبيض = 21
check(TypeLab::contrastRatio('#000000', '#FFFFFF') === 21.0, 'تباين أسود/أبيض = 21');
check(TypeLab::contrastRatio('#FFFFFF', '#000000') === 21.0, 'تباين أبيض/أسود = 21');
check(TypeLab::contrastRatio('#000000', '#000000') === 1.0, 'تباين لون مع نفسه = 1');

// 7) فحص تباين معروف
$check = TypeLab::checkContrast('#0F2A43', '#FFFFFF');
check($check['ratio'] > 4.5 && $check['aa'] === true, 'كحلي براعة على أبيض يمر AA (النسبة ' . $check['ratio'] . ')');
$weak = TypeLab::checkContrast('#CCCCCC', '#FFFFFF');
check($weak['aa'] === false, 'رمادي فاتح على أبيض يفشل AA');

// 8) ملف الاقترانات: 6 اقترانات صالحة
$data = json_decode(file_get_contents(__DIR__ . '/../data/pairings.json'), true);
check(count($data['pairings']) === 6, 'ملف الاقترانات به 6 اقترانات');
$allValid = true;
foreach ($data['pairings'] as $p) {
    try {
        $t = TypeLab::generateTokens($p);
        if ($t['scale']['base']['size'] != $p['baseSize']) {
            $allValid = false;
        }
    } catch (\Throwable) {
        $allValid = false;
    }
}
check($allValid, 'كل الاقترانات الستة تمر من المحرك');

echo "\n{$passed} ناجح، {$failed} فاشل\n";
exit($failed === 0 ? 0 : 1);
