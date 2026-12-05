'use strict';
/**
 * مثال Node — توليد رموز لاقترانين وطباعة Tailwind + CSS.
 * التشغيل: node examples/node-example.js
 */
const fs = require('node:fs');
const path = require('node:path');
const { generateTokens, toTailwindConfig, toCssVariables, toFigmaVariables, checkContrast } = require('../src/index.js');

const pairings = JSON.parse(fs.readFileSync(path.join(__dirname, '..', 'data', 'pairings.json'), 'utf8')).pairings;

for (const pairing of [pairings[0], pairings[3]]) {
  console.log('='.repeat(60));
  console.log(`الاقتران: ${pairing.name.ar} (${pairing.name.en})`);
  console.log(`الخطوط: عناوين «${pairing.headingFont}» — نص «${pairing.bodyFont}»`);
  console.log(`الاستخدام: ${pairing.use.ar}`);
  console.log('-'.repeat(60));

  const tokens = generateTokens(pairing);
  console.log('المقياس:');
  for (const [step, s] of Object.entries(tokens.scale)) {
    console.log(`  ${step.padEnd(4)} ${s.size}px / سطر ${s.lineHeight} / أقصى طول ${s.maxLineLengthCh}ch`);
  }

  console.log('\n--- Tailwind config ---');
  console.log(toTailwindConfig(pairing));

  console.log('\n--- CSS variables ---');
  console.log(toCssVariables(pairing));

  const figma = toFigmaVariables(pairing);
  console.log(`\n--- Figma Variables --- ${figma.collections.length} مجموعتان، ${Object.keys(figma.variables).length} متغيرًا`);

  const contrast = checkContrast('#0F2A43', '#FFFFFF');
  console.log(`\nالتباين (كحلي براعة على أبيض): ${contrast.ratio} — ${contrast.note}`);
}
