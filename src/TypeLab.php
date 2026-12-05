<?php

declare(strict_types=1);

namespace Baraa\TypeLab;

/**
 * Baraa Arabic Type Lab — محرك رموز الطباعة العربية (PHP نقي، بدون اعتماديات)
 * أسماء خطوط فقط — لا يتم تحميل أي ملف خط من أي شبكة.
 */
class TypeLab
{
    public const SCALE_STEPS = ['xs', 'sm', 'base', 'lg', 'xl', '2xl', '3xl'];

    private const EXPONENTS = ['xs' => -2, 'sm' => -1, 'base' => 0, 'lg' => 1, 'xl' => 2, '2xl' => 3, '3xl' => 4];
    private const LINE_HEIGHT_FACTOR = ['xs' => 1.15, 'sm' => 1.1, 'base' => 1.0, 'lg' => 0.95, 'xl' => 0.9, '2xl' => 0.85, '3xl' => 0.8];
    private const MAX_LINE_LENGTH_CH = ['xs' => 75, 'sm' => 70, 'base' => 65, 'lg' => 60, 'xl' => 55, '2xl' => 50, '3xl' => 45];
    private const ARABIC_SYSTEM_STACK = '"Segoe UI", Tahoma, "Noto Sans Arabic", "Geeza Pro", sans-serif';

    /** التحقق من المدخلات — أخطاء عربية واضحة */
    public static function validatePairing(array $pairing): array
    {
        if (empty($pairing['headingFont']) || !is_string($pairing['headingFont'])) {
            throw new \InvalidArgumentException('خط العناوين مطلوب ويجب أن يكون نصًا.');
        }
        if (empty($pairing['bodyFont']) || !is_string($pairing['bodyFont'])) {
            throw new \InvalidArgumentException('خط النص مطلوب ويجب أن يكون نصًا.');
        }
        $base = (float) ($pairing['baseSize'] ?? 0);
        if ($base < 14 || $base > 20) {
            throw new \InvalidArgumentException('حجم الخط الأساسي يجب أن يكون بين 14 و 20 بكسل.');
        }
        $ratio = (float) ($pairing['scaleRatio'] ?? 0);
        if ($ratio < 1.1 || $ratio > 1.5) {
            throw new \InvalidArgumentException('نسبة المقياس يجب أن تكون بين 1.1 و 1.5.');
        }
        $lh = (float) ($pairing['lineHeight'] ?? 0);
        if ($lh < 1.2 || $lh > 2.2) {
            throw new \InvalidArgumentException('ارتفاع السطر يجب أن يكون بين 1.2 و 2.2.');
        }
        return [
            'headingFont' => trim($pairing['headingFont']),
            'bodyFont' => trim($pairing['bodyFont']),
            'baseSize' => $base,
            'scaleRatio' => $ratio,
            'lineHeight' => $lh,
        ];
    }

    private static function round2(float $n): float
    {
        return round($n * 100) / 100;
    }

    /** توليد مقياس الطباعة الكامل */
    public static function generateScale(array $pairing): array
    {
        $p = self::validatePairing($pairing);
        $scale = [];
        foreach (self::SCALE_STEPS as $step) {
            $size = self::round2($p['baseSize'] * pow($p['scaleRatio'], self::EXPONENTS[$step]));
            $lineHeight = max(1.0, self::round2($p['lineHeight'] * self::LINE_HEIGHT_FACTOR[$step]));
            $scale[$step] = ['size' => $size, 'lineHeight' => $lineHeight, 'maxLineLengthCh' => self::MAX_LINE_LENGTH_CH[$step]];
        }
        return $scale;
    }

    public static function fontStack(string $fontName): string
    {
        return '"' . $fontName . '", ' . self::ARABIC_SYSTEM_STACK;
    }

    /** توليد كل الرموز من اقتران واحد */
    public static function generateTokens(array $pairing): array
    {
        $p = self::validatePairing($pairing);
        $scale = self::generateScale($p);
        return [
            'meta' => [
                'name' => 'baraa-arabic-type-lab', 'version' => '1.0.0',
                'headingFont' => $p['headingFont'], 'bodyFont' => $p['bodyFont'],
                'baseSize' => $p['baseSize'], 'scaleRatio' => $p['scaleRatio'], 'lineHeight' => $p['lineHeight'],
            ],
            'scale' => $scale,
            'fontFamily' => ['heading' => self::fontStack($p['headingFont']), 'body' => self::fontStack($p['bodyFont'])],
            'readability' => self::readability($scale),
        ];
    }

    /** مساعد القراءة: ارتفاع السطر الموصى به وأقصى طول سطر لكل حجم */
    public static function readability(array $scale): array
    {
        $out = [];
        foreach (self::SCALE_STEPS as $step) {
            $out[$step] = [
                'size' => $scale[$step]['size'],
                'recommendedLineHeight' => $scale[$step]['lineHeight'],
                'maxLineLengthCh' => $scale[$step]['maxLineLengthCh'],
            ];
        }
        return $out;
    }

    /** مقتطف إعدادات Tailwind CSS */
    public static function toTailwindConfig(array $pairing): string
    {
        $tokens = self::generateTokens($pairing);
        $lines = ['module.exports = {', '  theme: {', '    extend: {', '      fontFamily: {'];
        $lines[] = "        heading: ['{$tokens['meta']['headingFont']}', 'Segoe UI', 'Tahoma', 'Noto Sans Arabic', 'sans-serif'],";
        $lines[] = "        body: ['{$tokens['meta']['bodyFont']}', 'Segoe UI', 'Tahoma', 'Noto Sans Arabic', 'sans-serif'],";
        $lines[] = '      },';
        $lines[] = '      fontSize: {';
        foreach (self::SCALE_STEPS as $step) {
            $s = $tokens['scale'][$step];
            $lines[] = "        '{$step}': ['{$s['size']}px', { lineHeight: '{$s['lineHeight']}' }],";
        }
        $lines[] = '      },';
        $lines[] = '    },';
        $lines[] = '  },';
        $lines[] = '};';
        return implode("\n", $lines);
    }

    /** كتلة خصائص CSS المخصصة */
    public static function toCssVariables(array $pairing): string
    {
        $tokens = self::generateTokens($pairing);
        $lines = [':root {'];
        $lines[] = '  --font-heading: ' . $tokens['fontFamily']['heading'] . ';';
        $lines[] = '  --font-body: ' . $tokens['fontFamily']['body'] . ';';
        foreach (self::SCALE_STEPS as $step) {
            $s = $tokens['scale'][$step];
            $lines[] = "  --text-{$step}: {$s['size']}px;";
            $lines[] = "  --leading-{$step}: {$s['lineHeight']};";
            $lines[] = "  --measure-{$step}: {$s['maxLineLengthCh']}ch;";
        }
        $lines[] = '}';
        return implode("\n", $lines);
    }

    /** JSON متغيرات Figma — مجموعتان: عناوين ونص */
    public static function toFigmaVariables(array $pairing): array
    {
        $tokens = self::generateTokens($pairing);
        $variables = [];
        $headingsVars = [];
        $bodyVars = [];
        $n = 0;
        $addVar = function (string $collection, string $name, $value, string $type) use (&$variables, &$headingsVars, &$bodyVars, &$n) {
            $id = 'VariableID:' . (++$n);
            $variables[$id] = ['name' => $name, 'type' => $type, 'resolvedType' => $type === 'STRING' ? 'STRING' : 'FLOAT', 'valuesByMode' => ['1:0' => $value]];
            if ($collection === 'headings') {
                $headingsVars[] = $id;
            } else {
                $bodyVars[] = $id;
            }
        };
        $addVar('headings', 'font-family/heading', $tokens['meta']['headingFont'], 'STRING');
        $addVar('body', 'font-family/body', $tokens['meta']['bodyFont'], 'STRING');
        foreach (self::SCALE_STEPS as $step) {
            $s = $tokens['scale'][$step];
            $collection = in_array($step, ['base', 'sm', 'xs'], true) ? 'body' : 'headings';
            $addVar($collection, "font-size/{$step}", $s['size'], 'FLOAT');
            $addVar($collection, "line-height/{$step}", $s['lineHeight'], 'FLOAT');
        }
        return [
            'collections' => [
                ['id' => 'CollectionID:1', 'name' => 'Typography/Headings', 'modes' => [['modeId' => '1:0', 'name' => 'Default']], 'variableIds' => $headingsVars],
                ['id' => 'CollectionID:2', 'name' => 'Typography/Body', 'modes' => [['modeId' => '1:0', 'name' => 'Default']], 'variableIds' => $bodyVars],
            ],
            'variables' => $variables,
        ];
    }

    /** حساب نسبة تباين WCAG بين لونين بصيغة hex */
    public static function hexToRgb(string $hex): array
    {
        $clean = ltrim($hex, '#');
        if (!preg_match('/^[0-9a-fA-F]{6}$/', $clean)) {
            throw new \InvalidArgumentException('لون غير صالح: استخدم صيغة hex مثل #0F2A43.');
        }
        return [hexdec(substr($clean, 0, 2)), hexdec(substr($clean, 2, 2)), hexdec(substr($clean, 4, 2))];
    }

    public static function relativeLuminance(string $hex): float
    {
        $rgb = array_map(function (int $v): float {
            $c = $v / 255;
            return $c <= 0.03928 ? $c / 12.92 : pow(($c + 0.055) / 1.055, 2.4);
        }, self::hexToRgb($hex));
        return 0.2126 * $rgb[0] + 0.7152 * $rgb[1] + 0.0722 * $rgb[2];
    }

    public static function contrastRatio(string $foreground, string $background): float
    {
        $l1 = self::relativeLuminance($foreground);
        $l2 = self::relativeLuminance($background);
        [$hi, $lo] = $l1 >= $l2 ? [$l1, $l2] : [$l2, $l1];
        return self::round2(($hi + 0.05) / ($lo + 0.05));
    }

    /** ملاحظة تباين: هل يمر الزوج بمعايير AA / AAA */
    public static function checkContrast(string $foreground, string $background): array
    {
        $ratio = self::contrastRatio($foreground, $background);
        $note = $ratio >= 7 ? 'ممتاز: يطابق AAA للنص العادي.'
            : ($ratio >= 4.5 ? 'جيّد: يطابق AA للنص العادي.'
            : ($ratio >= 3 ? 'مقبول للنص الكبير فقط (AA Large).'
            : 'ضعيف: لا يطابق معايير الوصول — غيّر الألوان.'));
        return [
            'foreground' => $foreground, 'background' => $background, 'ratio' => $ratio,
            'aa' => $ratio >= 4.5, 'aaLarge' => $ratio >= 3, 'aaa' => $ratio >= 7, 'note' => $note,
        ];
    }
}
