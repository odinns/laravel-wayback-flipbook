import { chromium } from 'playwright';

const args = new Map();

for (let index = 2; index < process.argv.length; index++) {
  const key = process.argv[index];

  if (!key.startsWith('--')) {
    continue;
  }

  if (key === '--full-page' || key === '--no-full-page') {
    args.set(key, true);
    continue;
  }

  args.set(key, process.argv[index + 1]);
  index++;
}

const url = args.get('--url');
const output = args.get('--output');
const viewport = args.get('--viewport') || '1280x900';
const timeout = Number(args.get('--timeout') || 60) * 1000;
const waitUntil = args.get('--wait-until') || 'networkidle';
const [width, height] = viewport.split('x').map((value) => Number(value));

if (!url || !output || !width || !height) {
  console.error('Usage: render-screenshot.mjs --url URL --output PATH --viewport WIDTHxHEIGHT --timeout SECONDS --wait-until STATE [--full-page]');
  process.exit(2);
}

const browser = await chromium.launch();

try {
  const page = await browser.newPage({ viewport: { width, height } });

  await page.goto(url, { timeout, waitUntil });
  await page.screenshot({
    path: output,
    fullPage: args.has('--full-page'),
    type: 'png',
  });
} finally {
  await browser.close();
}
