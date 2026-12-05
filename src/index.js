'use strict';
/**
 * Baraa Arabic Type Lab — محرك رموز الطباعة العربية
 * صفر اعتماديات. أسماء خطوط فقط — لا يتم تحميل أي ملف خط من أي شبكة.
 */

const SCALE_STEPS = ['xs', 'sm', 'base', 'lg', 'xl', '2xl', '3xl'];
const SCALE_EXPONENTS = { xs: -2, sm: -1, base: 0, lg: 1, xl: 2, '2xl': 3, '3xl': 4 };
const LINE_HEIGHT_FACTOR = { xs: 1.15, sm: 1.1, base: 1, lg: 0.95, xl: 0.9, '2xl': 0.85, '3xl': 0.8 };
const MAX_LINE_LENGTH_CH = { xs: 75, sm: 70, base: 65, lg: 60, xl: 55, '2xl': 50, '3xl': 45 };

const ARABIC_SYSTEM_STACK = '"Segoe UI", Tahoma, "Noto Sans Arabic", "Geeza Pro", sans-serif';

/** التحقق من المدخلات — أخطاء عربية واضحة */
function validatePairing(pairing) {
  if (!pairing || typeof pairing !== 'object') throw new Error('بيانات الاقتران غير صالحة: يجب تمرير كائن اقتران.');
  if (!pairing.headingFont || typeof pairing.headingFont !== 'string') throw new Error('خط العناوين مطلوب ويجب أن يكون نصًا.');
  if (!pairing.bodyFont || typeof pairing.bodyFont !== 'string') throw new Error('خط النص مطلوب ويجب أن يكون نصًا.');
  const base = Number(pairing.baseSize);
  if (!Number.isFinite(base) || base < 14 || base > 20) throw new Error('حجم الخط الأساسي يجب أن يكون بين 14 و 20 بكسل.');
  const ratio = Number(pairing.scaleRatio);
  if (!Number.isFinite(ratio) || ratio < 1.1 || ratio > 1.5) throw new Error('نسبة المقياس يجب أن تكون بين 1.1 و 1.5.');
  const lh = Number(pairing.lineHeight);
  if (!Number.isFinite(lh) || lh < 1.2 || lh > 2.2) throw new Error('ارتفاع السطر يجب أن يكون بين 1.2 و 2.2.');
  return { headingFont: pairing.headingFont.trim(), bodyFont: pairing.bodyFont.trim(), baseSize: base, scaleRatio: ratio, lineHeight: lh };
}

function round2(n) { return Math.round(n * 100) / 100; }

/** توليد مقياس الطباعة الكامل */
function generateScale(pairing) {
  const p = validatePairing(pairing);
  const scale = {};
  for (const step of SCALE_STEPS) {
    const size = round2(p.baseSize * Math.pow(p.scaleRatio, SCALE_EXPONENTS[step]));
    const lineHeight = Math.max(1, round2(p.lineHeight * LINE_HEIGHT_FACTOR[step]));
    scale[step] = { size, lineHeight, maxLineLengthCh: MAX_LINE_LENGTH_CH[step] };
  }
  return scale;
}

/** مكدس خطوط النظام العربي لاسم خط معيّن */
function fontStack(fontName) {
  return `"${fontName}", ${ARABIC_SYSTEM_STACK}`;
}

/** توليد كل الرموز من اقتران واحد */
function generateTokens(pairing) {
  const p = validatePairing(pairing);
  const scale = generateScale(p);
  return {
    meta: { name: 'baraa-arabic-type-lab', version: '1.0.0', headingFont: p.headingFont, bodyFont: p.bodyFont, baseSize: p.baseSize, scaleRatio: p.scaleRatio, lineHeight: p.lineHeight },
    scale,
    fontFamily: { heading: fontStack(p.headingFont), body: fontStack(p.bodyFont) },
    readability: readability(scale),
  };
}

/** مساعد القراءة: ارتفاع السطر الموصى به وأقصى طول سطر لكل حجم */
function readability(scale) {
  const out = {};
  for (const step of SCALE_STEPS) {
    out[step] = {
      size: scale[step].size,
      recommendedLineHeight: scale[step].lineHeight,
      maxLineLengthCh: scale[step].maxLineLengthCh,
    };
  }
  return out;
}

/** مقتطف إعدادات Tailwind CSS */
function toTailwindConfig(pairing) {
  const tokens = generateTokens(pairing);
  const lines = [];
  lines.push('module.exports = {');
  lines.push('  theme: {');
  lines.push('    extend: {');
  lines.push('      fontFamily: {');
  lines.push(`        heading: ['${tokens.meta.headingFont}', 'Segoe UI', 'Tahoma', 'Noto Sans Arabic', 'sans-serif'],`);
  lines.push(`        body: ['${tokens.meta.bodyFont}', 'Segoe UI', 'Tahoma', 'Noto Sans Arabic', 'sans-serif'],`);
  lines.push('      },');
  lines.push('      fontSize: {');
  for (const step of SCALE_STEPS) {
    const s = tokens.scale[step];
    lines.push(`        '${step}': ['${s.size}px', { lineHeight: '${s.lineHeight}' }],`);
  }
  lines.push('      },');
  lines.push('    },');
  lines.push('  },');
  lines.push('};');
  return lines.join('\n');
}

/** كتلة خصائص CSS المخصصة */
function toCssVariables(pairing) {
  const tokens = generateTokens(pairing);
  const lines = [':root {'];
  lines.push(`  --font-heading: ${tokens.fontFamily.heading};`);
  lines.push(`  --font-body: ${tokens.fontFamily.body};`);
  for (const step of SCALE_STEPS) {
    const s = tokens.scale[step];
    lines.push(`  --text-${step}: ${s.size}px;`);
    lines.push(`  --leading-${step}: ${s.lineHeight};`);
    lines.push(`  --measure-${step}: ${s.maxLineLengthCh}ch;`);
  }
  lines.push('}');
  return lines.join('\n');
}

/** JSON متغيرات Figma — مجموعتان: عناوين ونص */
function toFigmaVariables(pairing) {
  const tokens = generateTokens(pairing);
  const variables = {};
  const headingsVars = [];
  const bodyVars = [];
  let n = 0;
  const addVar = (collection, name, value, type) => {
    const id = `VariableID:${++n}`;
    variables[id] = { name, type, resolvedType: type === 'STRING' ? 'STRING' : 'FLOAT', valuesByMode: { '1:0': value } };
    (collection === 'headings' ? headingsVars : bodyVars).push(id);
    return id;
  };
  addVar('headings', 'font-family/heading', tokens.meta.headingFont, 'STRING');
  addVar('body', 'font-family/body', tokens.meta.bodyFont, 'STRING');
  for (const step of SCALE_STEPS) {
    const s = tokens.scale[step];
    addVar(step === 'base' || step === 'sm' || step === 'xs' ? 'body' : 'headings', `font-size/${step}`, s.size, 'FLOAT');
    addVar(step === 'base' || step === 'sm' || step === 'xs' ? 'body' : 'headings', `line-height/${step}`, s.lineHeight, 'FLOAT');
  }
  return {
    collections: [
      { id: 'CollectionID:1', name: 'Typography/Headings', modes: [{ modeId: '1:0', name: 'Default' }], variableIds: headingsVars },
      { id: 'CollectionID:2', name: 'Typography/Body', modes: [{ modeId: '1:0', name: 'Default' }], variableIds: bodyVars },
    ],
    variables,
  };
}

/** حساب نسبة تباين WCAG بين لونين بصيغة hex */
function hexToRgb(hex) {
  const clean = String(hex).replace('#', '');
  if (!/^[0-9a-fA-F]{6}$/.test(clean)) throw new Error('لون غير صالح: استخدم صيغة hex مثل #0F2A43.');
  return [parseInt(clean.slice(0, 2), 16), parseInt(clean.slice(2, 4), 16), parseInt(clean.slice(4, 6), 16)];
}

function relativeLuminance(hex) {
  const rgb = hexToRgb(hex).map((v) => {
    const c = v / 255;
    return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
  });
  return 0.2126 * rgb[0] + 0.7152 * rgb[1] + 0.0722 * rgb[2];
}

function contrastRatio(foreground, background) {
  const l1 = relativeLuminance(foreground);
  const l2 = relativeLuminance(background);
  const [hi, lo] = l1 >= l2 ? [l1, l2] : [l2, l1];
  return round2((hi + 0.05) / (lo + 0.05));
}

/** ملاحظة تباين: هل يمر الزوج بمعايير AA / AAA */
function checkContrast(foreground, background) {
  const ratio = contrastRatio(foreground, background);
  return {
    foreground, background, ratio,
    aa: ratio >= 4.5,
    aaLarge: ratio >= 3,
    aaa: ratio >= 7,
    note: ratio >= 7 ? 'ممتاز: يطابق AAA للنص العادي.' : ratio >= 4.5 ? 'جيّد: يطابق AA للنص العادي.' : ratio >= 3 ? 'مقبول للنص الكبير فقط (AA Large).' : 'ضعيف: لا يطابق معايير الوصول — غيّر الألوان.',
  };
}

module.exports = {
  validatePairing, generateScale, generateTokens, readability,
  toTailwindConfig, toCssVariables, toFigmaVariables,
  fontStack, contrastRatio, checkContrast, hexToRgb, relativeLuminance,
  SCALE_STEPS,
};
