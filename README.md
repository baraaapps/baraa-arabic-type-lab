# مختبر براعة للخطوط العربية — Baraa Arabic Type Lab

> جرّب اقترانات الخطوط العربية في واجهات حقيقية، وصدّر رموز تصميم جاهزة.

## المشكلة

الطباعة العربية ما زالت تخمينًا عند معظم المصممين: خط عنوان جميل مع خط نص لا ينسجم معه،
أحجام بلا نظام، وارتفاع سطر عشوائي يجعل القراءة متعبة. النتيجة واجهات عربية تبدو «غير مريحة»
دون أن يعرف أحد السبب.

هذا المختبر يحوّل التخمين إلى نظام: اختر اقترانًا منسّقًا، جرّبه فورًا في واجهات حقيقية
(متجر، بطاقة منتج، نموذج، جدول، مقال)، ثم صدّر الرموز جاهزة لمشروعك.

## البدء السريع

```bash
# Node (صفر اعتماديات)
node examples/node-example.js
npm test

# PHP (خالص، بدون PHPUnit)
php examples/php-example.php
php tests/run.php

# العرض التفاعلي — افتح الملف مباشرة أو:
python3 -m http.server 8000 --directory demo
# ثم افتح http://localhost:8000
```

## الاقترانات الستة

| الاقتران | خط العناوين | خط النص | الاستخدام |
|---|---|---|---|
| القاهرة الحديثة | Cairo | IBM Plex Sans Arabic | صفحات هبوط |
| تجوال المتجر | Tajawal | Tajawal | متاجر إلكترونية |
| بلكس الاحترافية | IBM Plex Sans Arabic | IBM Plex Sans Arabic | لوحات تحكم |
| كوفي الأخبار | Noto Kufi Arabic | Tajawal | مواقع إخبارية |
| القاهرة المؤسسية | Cairo | Tajawal | مواقع شركات |
| أميري المقالات | Amiri | IBM Plex Sans Arabic | مقالات ومدونات |

> ملاحظة: نستخدم **أسماء الخطوط فقط** — لا يتم تحميل أي ملف خط من أي شبكة.
> العرض يستخدم مكدسات خطوط النظام العربية.

## مرجع صيغة الرموز

```js
generateTokens({
  headingFont: 'Cairo',
  bodyFont: 'IBM Plex Sans Arabic',
  baseSize: 16,      // 14–20
  scaleRatio: 1.25,  // 1.1–1.5
  lineHeight: 1.7,   // 1.2–2.2
})
// → {
//   meta: { headingFont, bodyFont, baseSize, scaleRatio, lineHeight },
//   scale: {
//     xs:   { size: 10.24, lineHeight: 1.95, maxLineLengthCh: 75 },
//     sm:   { size: 12.8,  lineHeight: 1.87, maxLineLengthCh: 70 },
//     base: { size: 16,    lineHeight: 1.7,  maxLineLengthCh: 65 },
//     lg:   { size: 20,    lineHeight: 1.62, maxLineLengthCh: 60 },
//     xl:   { size: 25,    lineHeight: 1.53, maxLineLengthCh: 55 },
//     '2xl':{ size: 31.25, lineHeight: 1.44, maxLineLengthCh: 50 },
//     '3xl':{ size: 39.06, lineHeight: 1.36, maxLineLengthCh: 45 }
//   },
//   fontFamily: { heading: '"Cairo", "Segoe UI", ...', body: '...' },
//   readability: { /* ارتفاع السطر الموصى به + أقصى طول سطر لكل حجم */ }
// }
```

قواعد المقياس: كل خطوة = السابقة × نسبة المقياس. الأحجام الكبيرة ارتفاع سطرها أقل،
والأحجام الصغيرة أقصى طول سطرها أطول — لأن العين تقرأ النص الكبير بسطر أقصر.

## صيغ التصدير

| الصيغة | الدالة | الاستخدام |
|---|---|---|
| Tailwind config | `toTailwindConfig(pairing)` | انسخها في `tailwind.config.js` (`fontFamily` + `fontSize`) |
| CSS variables | `toCssVariables(pairing)` | كتلة `:root` فيها `--text-*` و`--leading-*` و`--measure-*` |
| Figma Variables | `toFigmaVariables(pairing)` | JSON بمجموعتين: `Typography/Headings` و`Typography/Body` |

## الاستخدام

### Node.js

```js
const { generateTokens, toTailwindConfig, toCssVariables, toFigmaVariables, checkContrast } = require('@baraa/arabic-type-lab');

const tokens = generateTokens({ headingFont: 'Cairo', bodyFont: 'Tajawal', baseSize: 16, scaleRatio: 1.25, lineHeight: 1.7 });
console.log(toTailwindConfig(tokens.meta));
console.log(toCssVariables(tokens.meta));
console.log(JSON.stringify(toFigmaVariables(tokens.meta), null, 2));

// التباين (WCAG)
console.log(checkContrast('#0F2A43', '#FFFFFF'));
// → { ratio: 14.66, aa: true, aaa: true, note: 'ممتاز: يطابق AAA للنص العادي.' }
```

### PHP

```php
<?php
require 'vendor/autoload.php';
use Baraa\TypeLab\TypeLab;

$pairing = ['headingFont' => 'Cairo', 'bodyFont' => 'Tajawal', 'baseSize' => 16, 'scaleRatio' => 1.25, 'lineHeight' => 1.7];
$tokens  = TypeLab::generateTokens($pairing);
echo TypeLab::toTailwindConfig($pairing);
echo TypeLab::toCssVariables($pairing);
echo json_encode(TypeLab::toFigmaVariables($pairing), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
echo TypeLab::checkContrast('#0F2A43', '#FFFFFF')['note'];
```

## التحقق من المدخلات

المدخلات غير الصالحة تُرفض برسائل عربية واضحة:

- نسبة المقياس يجب أن تكون بين 1.1 و 1.5.
- حجم الخط الأساسي يجب أن يكون بين 14 و 20 بكسل.
- ارتفاع السطر يجب أن يكون بين 1.2 و 2.2.

## الاختبارات

```bash
npm test            # 9 اختبارات Node (node:test)
php tests/run.php   # 33 فحصًا PHP (بدون PHPUnit)
```

تغطي الاختبارات: رياضيات المقياس، مخرجات Tailwind وCSS، تحليل JSON فيغما،
رفض المدخلات غير الصالحة، ورياضيات التباين (أسود على أبيض = 21).

## الرخصة

MIT — Copyright 2026 Baraa (براعة).

---

# Baraa Arabic Type Lab

> Test Arabic font pairings in real interfaces, and export ready-to-use design tokens.

## The problem

Arabic typography is still guesswork for most designers: a beautiful heading font paired
with a body font that doesn't match, sizes with no system, and random line-heights that
tire the reader. The result is Arabic interfaces that feel "off" without anyone knowing why.

This lab turns guessing into a system: pick a curated pairing, try it instantly in real
interfaces (store hero, product card, form, data table, article), then export the tokens
ready for your project.

## Quick start

```bash
# Node (zero dependencies)
node examples/node-example.js
npm test

# PHP (pure, no PHPUnit)
php examples/php-example.php
php tests/run.php

# Interactive demo — open the file directly, or:
python3 -m http.server 8000 --directory demo
# then open http://localhost:8000
```

## The six pairings

| Pairing | Heading font | Body font | Best for |
|---|---|---|---|
| Modern Cairo | Cairo | IBM Plex Sans Arabic | Landing pages |
| Tajawal Store | Tajawal | Tajawal | E-commerce stores |
| Plex Professional | IBM Plex Sans Arabic | IBM Plex Sans Arabic | Dashboards |
| Kufi News | Noto Kufi Arabic | Tajawal | News sites |
| Corporate Cairo | Cairo | Tajawal | Corporate websites |
| Amiri Articles | Amiri | IBM Plex Sans Arabic | Articles & blogs |

> Note: we use **font names only** — no font file is ever loaded from any network.
> The demo uses system Arabic font stacks.

## Token format reference

See the Arabic section above — `generateTokens()` returns `meta`, a 7-step `scale`
(`xs` → `3xl`, each step = previous × ratio), `fontFamily` stacks, and a `readability`
helper (recommended line-height + max line length in `ch` per size).

## Export formats

| Format | Function | Use |
|---|---|---|
| Tailwind config | `toTailwindConfig(pairing)` | Paste into `tailwind.config.js` (`fontFamily` + `fontSize`) |
| CSS variables | `toCssVariables(pairing)` | A `:root` block with `--text-*`, `--leading-*`, `--measure-*` |
| Figma Variables | `toFigmaVariables(pairing)` | JSON with two collections: `Typography/Headings` and `Typography/Body` |

## Usage

Node and PHP usage examples are in the Arabic section above and in
`examples/node-example.js` and `examples/php-example.php`.

## Input validation

Invalid inputs are rejected with clear Arabic errors:

- Scale ratio must be between 1.1 and 1.5.
- Base size must be between 14 and 20 px.
- Line height must be between 1.2 and 2.2.

## Tests

```bash
npm test            # 9 Node tests (node:test)
php tests/run.php   # 33 PHP checks (no PHPUnit)
```

Tests cover: scale math, Tailwind and CSS output, Figma JSON parsing,
invalid-input rejection, and contrast math (black on white = 21).

## License

MIT — Copyright 2026 Baraa (براعة).
