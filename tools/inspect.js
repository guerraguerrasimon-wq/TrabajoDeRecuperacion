const { chromium } = require('playwright');
const fs = require('fs');

(async () => {
  const browser = await chromium.launch({ channel: 'chrome', headless: true });
  const page = await browser.newPage({ viewport: { width: 1440, height: 1000 }, deviceScaleFactor: 1 });
  const base = 'http://127.0.0.1:8000';
  await page.goto(base + '/login', { waitUntil: 'networkidle' });
  await page.screenshot({ path: 'shots/login.png', fullPage: true });
  await page.fill('#email', 'admin@sena.edu.co');
  await page.fill('#password', 'Admin123*');
  await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle' }), page.click('button[type=submit]')]);
  await page.screenshot({ path: 'shots/dashboard.png', fullPage: true });
  await page.goto(base + '/aprendices', { waitUntil: 'networkidle' });
  await page.screenshot({ path: 'shots/aprendices.png', fullPage: true });
  await page.goto(base + '/aprendices/1', { waitUntil: 'networkidle' });
  await page.screenshot({ path: 'shots/detalle.png', fullPage: true });
  await page.goto(base + '/reportes', { waitUntil: 'networkidle' });
  await page.screenshot({ path: 'shots/reportes.png', fullPage: true });
  await page.goto(base + '/aprendices/create', { waitUntil: 'networkidle' });
  await page.screenshot({ path: 'shots/crear.png', fullPage: true });
  console.log('screenshots ok');
  await browser.close();
})();
