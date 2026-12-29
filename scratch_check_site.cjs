const { chromium } = require('playwright');
(async () => {
  const browser = await chromium.launch({ executablePath: '/opt/pw-browsers/chromium', headless: true });
  const page = await browser.newPage();
  const errors = [];
  const failedReqs = [];
  page.on('console', msg => { if (msg.type() === 'error') errors.push(msg.text()); });
  page.on('pageerror', err => errors.push('PAGEERROR: ' + err.message));
  page.on('requestfailed', req => failedReqs.push(req.url() + ' => ' + (req.failure()?.errorText)));
  page.on('response', async resp => {
    if (resp.status() >= 400) failedReqs.push(resp.url() + ' => HTTP ' + resp.status());
  });
  await page.goto('https://printmont.com/', { waitUntil: 'networkidle', timeout: 30000 });
  await page.waitForTimeout(3000);
  console.log('=== Console/Page Errors ===');
  console.log(errors.join('\n'));
  console.log('=== Failed/Error Requests ===');
  console.log(failedReqs.join('\n'));
  await page.screenshot({ path: '/tmp/printmont_home.png', fullPage: true });
  await browser.close();
})();
