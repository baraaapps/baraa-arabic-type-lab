<?php
/**
 * مثال PHP — توليد رموز لاقترانين وطباعة Tailwind + CSS.
 * التشغيل: php examples/php-example.php
 */
declare(strict_types=1);

require __DIR__ . '/../src/TypeLab.php';

use Baraa\TypeLab\TypeLab;

$pairings = json_decode(file_get_contents(__DIR__ . '/../data/pairings.json'), true)['pairings'];

foreach ([$pairings[0], $pairings[3]] as $pairing) {
    echo str_repeat('=', 60) . "\n";
    echo "الاقتران: {$pairing['name']['ar']} ({$pairing['name']['en']})\n";
    echo "الخطوط: عناوين «{$pairing['headingFont']}» — نص «{$pairing['bodyFont']}»\n";
    echo "الاستخدام: {$pairing['use']['ar']}\n";
    echo str_repeat('-', 60) . "\n";

    $tokens = TypeLab::generateTokens($pairing);
    echo "المقياس:\n";
    foreach ($tokens['scale'] as $step => $s) {
        echo "  " . str_pad($step, 4) . " {$s['size']}px / سطر {$s['lineHeight']} / أقصى طول {$s['maxLineLengthCh']}ch\n";
    }

    echo "\n--- Tailwind config ---\n";
    echo TypeLab::toTailwindConfig($pairing) . "\n";

    echo "\n--- CSS variables ---\n";
    echo TypeLab::toCssVariables($pairing) . "\n";

    $figma = TypeLab::toFigmaVariables($pairing);
    echo "\n--- Figma Variables --- " . count($figma['collections']) . " مجموعتان، " . count($figma['variables']) . " متغيرًا\n";

    $contrast = TypeLab::checkContrast('#0F2A43', '#FFFFFF');
    echo "\nالتباين (كحلي براعة على أبيض): {$contrast['ratio']} — {$contrast['note']}\n";
}
