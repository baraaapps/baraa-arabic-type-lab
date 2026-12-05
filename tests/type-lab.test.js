'use strict';
/**
 * اختبارات Baraa Arabic Type Lab — Node (node:test)، بدون اعتماديات وبدون شبكة.
 */
const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {
  generateScale, generateTokens, toTailwindConfig, toCssVariables,
  toFigmaVariables, contrastRatio, checkContrast, validatePairing,
} = require('../src/index.js');

const PAIRING = { headingFont: 'Cairo', bodyFont: 'IBM Plex Sans Arabic', baseSize: 16, scaleRatio: 1.25, lineHeight: 1.7 };

test('رياضيات المقياس: كل خطوة = السابقة × النسبة', () => {
  const scale = generateScale(PAIRING);
  const steps = ['xs', 'sm', 'base', 'lg', 'xl', '2xl', '3xl'];
  for (let i = 1; i < steps.length; i++) {
    const expected = Math.round(scale[steps[i - 1]].size * PAIRING.scaleRatio * 100) / 100;
    assert.equal(scale[steps[i]].size, expected, `${steps[i]} يجب أن يساوي ${steps[i - 1]} × 1.25`);
  }
  assert.equal(scale.base.size, 16);
  assert.equal(scale.xl.size, 25);
  assert.equal(scale['3xl'].size, 39.06);
});

test('المقياس يحتوي كل الأحجام السبعة مع ارتفاع سطر وطول سطر', () => {
  const scale = generateScale(PAIRING);
  for (const step of ['xs', 'sm', 'base', 'lg', 'xl', '2xl', '3xl']) {
    assert.ok(scale[step].size > 0);
    assert.ok(scale[step].lineHeight >= 1);
    assert.ok(scale[step].maxLineLengthCh >= 45 && scale[step].maxLineLengthCh <= 75);
  }
  // الأحجام الكبيرة لها ارتفاع سطر أقل، والصغيرة لها طول سطر أطول
  assert.ok(scale['3xl'].lineHeight < scale.base.lineHeight);
  assert.ok(scale.xs.maxLineLengthCh > scale['3xl'].maxLineLengthCh);
});

test('مخرجات Tailwind تحتوي الخطين وأحجام المقياس', () => {
  const out = toTailwindConfig(PAIRING);
  assert.match(out, /Cairo/);
  assert.match(out, /IBM Plex Sans Arabic/);
  assert.match(out, /fontFamily/);
  assert.match(out, /'base': \['16px'/);
  assert.match(out, /'3xl': \['39\.06px'/);
});

test('متغيرات CSS بصيغة صالحة', () => {
  const out = toCssVariables(PAIRING);
  assert.match(out, /^:root \{/);
  assert.match(out, /--font-heading: "Cairo"/);
  assert.match(out, /--font-body: "IBM Plex Sans Arabic"/);
  assert.match(out, /--text-base: 16px;/);
  assert.match(out, /--leading-base: 1\.7;/);
  assert.match(out, /--measure-base: 65ch;/);
  assert.match(out, /\}$/);
  // كل سطر متغير بصيغة --name: value;
  for (const line of out.split('\n').slice(1, -1)) {
    assert.match(line, /^\s+--[a-z0-9-]+: .+;$/);
  }
});

test('JSON فيغما يُحلَّل وبه المجموعتان', () => {
  const figma = toFigmaVariables(PAIRING);
  const parsed = JSON.parse(JSON.stringify(figma)); // يثبت أن البنية قابلة للتسلسل والتحليل
  assert.equal(parsed.collections.length, 2);
  assert.deepEqual(parsed.collections.map((c) => c.name), ['Typography/Headings', 'Typography/Body']);
  assert.ok(parsed.collections[0].variableIds.length > 0);
  assert.ok(parsed.collections[1].variableIds.length > 0);
  const names = Object.values(parsed.variables).map((v) => v.name);
  assert.ok(names.includes('font-family/heading'));
  assert.ok(names.includes('font-size/3xl'));
});

test('رفض نسبة مقياس غير صالحة برسالة عربية', () => {
  assert.throws(() => validatePairing({ ...PAIRING, scaleRatio: 1.0 }), /نسبة المقياس/);
  assert.throws(() => validatePairing({ ...PAIRING, scaleRatio: 1.6 }), /نسبة المقياس/);
  assert.throws(() => validatePairing({ ...PAIRING, baseSize: 13 }), /حجم الخط الأساسي/);
  assert.throws(() => validatePairing({ ...PAIRING, baseSize: 21 }), /حجم الخط الأساسي/);
  assert.throws(() => validatePairing({ ...PAIRING, lineHeight: 1.0 }), /ارتفاع السطر/);
  assert.throws(() => generateTokens({ ...PAIRING, scaleRatio: 2 }), /نسبة المقياس/);
});

test('رياضيات التباين: أسود على أبيض = 21', () => {
  assert.equal(contrastRatio('#000000', '#FFFFFF'), 21);
  assert.equal(contrastRatio('#FFFFFF', '#000000'), 21);
  assert.equal(contrastRatio('#000000', '#000000'), 1);
});

test('فحص تباين معروف: كحلي براعة على أبيض يمر AA', () => {
  const check = checkContrast('#0F2A43', '#FFFFFF');
  assert.ok(check.ratio > 4.5, `النسبة ${check.ratio} يجب أن تتجاوز 4.5`);
  assert.equal(check.aa, true);
  assert.equal(typeof check.note, 'string');
  // رمادي فاتح على أبيض يجب أن يفشل
  const weak = checkContrast('#CCCCCC', '#FFFFFF');
  assert.equal(weak.aa, false);
});

test('ملف الاقترانات: 6 اقترانات صالحة', () => {
  const data = JSON.parse(fs.readFileSync(path.join(__dirname, '..', 'data', 'pairings.json'), 'utf8'));
  assert.equal(data.pairings.length, 6);
  const ids = new Set();
  for (const p of data.pairings) {
    assert.ok(p.id && !ids.has(p.id));
    ids.add(p.id);
    assert.ok(p.name.ar && p.name.en);
    assert.ok(p.headingFont && p.bodyFont);
    assert.ok(p.use.ar && p.use.en);
    // كل اقتران يمر من المحرك بدون خطأ
    const tokens = generateTokens(p);
    assert.equal(tokens.scale.base.size, p.baseSize);
  }
});
