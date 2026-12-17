// Renders the synthetic Arabic receipts used by RealOcrMeasurementTest.
// Usage: node generate.cjs <path to a Playwright package> [chromium executable]
// The merchant, items and amounts are invented. Text is laid out by Chromium with the
// Noto Naskh Arabic font, so Arabic letters are shaped and joined as on a printed receipt.
const path = require('node:path');
const {writeFileSync} = require('node:fs');
const {chromium} = require(process.argv[2] || 'playwright');

const toArabicDigits = s => s.replace(/[0-9]/g, d => '٠١٢٣٤٥٦٧٨٩'[d]).replace(/\./g, '٫');
const expected = {merchant: 'بقالة الريحان', date: '2026-11-14', currency: 'ILS', total_decimal: '87.50'};
const items = [['خبز', '12.00'], ['حليب', '18.50'], ['قهوة', '45.00'], ['ماء', '12.00']];

const receipt = ({digits, photo}) => {
  const n = digits === 'arabic' ? toArabicDigits : s => s;
  const rows = items.map(([name, price]) => `<tr><td>${name}</td><td class="amount">${n(price)}</td></tr>`).join('');
  return `<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><style>
    body{margin:0;background:${photo ? '#9a9387' : '#fff'};display:grid;place-items:center;min-height:100vh}
    .paper{width:360px;padding:28px 26px;background:${photo ? '#efeadf' : '#fff'};font:22px 'Noto Naskh Arabic';color:#1b1b1b;
      ${photo ? 'transform:rotate(-2deg);filter:blur(0.7px) contrast(0.82) brightness(0.97);box-shadow:0 6px 18px #0006' : ''}}
    h1{font-size:30px;text-align:center;margin:0 0 6px} p{margin:4px 0;text-align:center}
    table{width:100%;border-collapse:collapse;margin:14px 0} td{padding:4px 0} .amount{text-align:left;direction:ltr}
    .total td{border-top:2px dashed #333;padding-top:10px;font-weight:700;font-size:26px}
  </style></head><body><div class="paper">
    <h1>${expected.merchant}</h1>
    <p>شارع الجامعة، رام الله</p>
    <p>التاريخ: ${n('14/11/2026')}</p>
    <table>${rows}
      <tr><td>المجموع الفرعي</td><td class="amount">${n('87.50')}</td></tr>
      <tr class="total"><td>الإجمالي</td><td class="amount">${n('87.50')} شيكل</td></tr>
    </table>
    <p>شكرا لزيارتكم</p>
  </div></body></html>`;
};

const variants = [
  {file: 'clean-western-digits.png', digits: 'western', photo: false, scale: 2},
  {file: 'clean-arabic-digits.png', digits: 'arabic', photo: false, scale: 2},
  {file: 'photo-western-digits.png', digits: 'western', photo: true, scale: 1},
];

(async () => {
  const browser = await chromium.launch(process.argv[3] ? {executablePath: process.argv[3]} : {});
  for (const v of variants) {
    const page = await browser.newPage({viewport: {width: 480, height: 720}, deviceScaleFactor: v.scale});
    await page.setContent(receipt(v));
    await page.evaluate(() => document.fonts.ready);
    await page.screenshot({path: path.join(__dirname, v.file)});
    await page.close();
  }
  await browser.close();
  writeFileSync(path.join(__dirname, 'expected.json'), JSON.stringify({
    note: 'Synthetic receipts. Every variant shows the same merchant, date, currency and total.',
    expected,
    variants: variants.map(({file, digits, photo, scale}) => ({file, digits, photo, device_scale_factor: scale})),
  }, null, 2) + '\n');
})();
