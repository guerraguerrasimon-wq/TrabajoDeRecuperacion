const { chromium } = require('playwright');

(async () => {
  const browser = await chromium.launch({ channel: 'chrome', headless: true });
  const base = 'http://127.0.0.1:8000';
  const results = {};

  for (const viewport of [
    { name: 'desktop', width: 1440, height: 1000 },
    { name: 'tablet', width: 820, height: 1000 },
    { name: 'mobile', width: 390, height: 844 }
  ]) {
    const page = await browser.newPage({ viewport });
    const errors = [];
    page.on('console', (msg) => { if (msg.type() === 'error') errors.push(msg.text()); });
    page.on('pageerror', (error) => errors.push(error.message));

    await page.goto(base + '/login', { waitUntil: 'networkidle' });
    results[viewport.name] = {};
    results[viewport.name].login = await page.evaluate(() => {
      const sidebar = document.querySelector('.login-brand');
      const form = document.querySelector('.login-form-side');
      return {
        scrollWidth: document.documentElement.scrollWidth,
        clientWidth: document.documentElement.clientWidth,
        brandVisible: sidebar ? getComputedStyle(sidebar).display !== 'none' : null,
        brandWidth: sidebar ? Math.round(sidebar.getBoundingClientRect().width) : null,
        formWidth: form ? Math.round(form.getBoundingClientRect().width) : null,
        h1: document.querySelector('.login-copy h1')?.textContent.trim(),
        formTitle: document.querySelector('.login-card h2')?.textContent.trim(),
        horizontalOverflow: document.documentElement.scrollWidth > document.documentElement.clientWidth + 1
      };
    });

    await page.fill('#email', 'admin@sena.edu.co');
    await page.fill('#password', 'Admin123*');
    await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle' }), page.click('button[type=submit]')]);

    results[viewport.name].dashboard = await page.evaluate(() => {
      const sidebar = document.querySelector('.sidebar');
      const main = document.querySelector('.app-main');
      const content = document.querySelector('.app-content');
      const s = sidebar ? getComputedStyle(sidebar) : null;
      return {
        scrollWidth: document.documentElement.scrollWidth,
        clientWidth: document.documentElement.clientWidth,
        horizontalOverflow: document.documentElement.scrollWidth > document.documentElement.clientWidth + 1,
        sidebar: s ? {
          display: s.display,
          visibility: s.visibility,
          position: s.position,
          width: Math.round(sidebar.getBoundingClientRect().width),
          left: Math.round(sidebar.getBoundingClientRect().left),
          transform: s.transform
        } : null,
        mainMarginLeft: main ? getComputedStyle(main).marginLeft : null,
        contentWidth: content ? Math.round(content.getBoundingClientRect().width) : null,
        statCards: document.querySelectorAll('.stat-card').length,
        heroTitle: document.querySelector('.hero-card h2')?.textContent.trim(),
        apiStatus: document.querySelector('[data-api-health-result]')?.textContent.trim(),
        activeNav: document.querySelector('.sidebar-nav .nav-link.active')?.textContent.trim()
      };
    });

    await page.goto(base + '/aprendices', { waitUntil: 'networkidle' });
    results[viewport.name].aprendices = await page.evaluate(() => ({
      horizontalOverflow: document.documentElement.scrollWidth > document.documentElement.clientWidth + 1,
      rows: document.querySelectorAll('.table-app tbody tr').length,
      filters: document.querySelectorAll('.filter-card select').length,
      pageHeading: document.querySelector('.page-heading h2')?.textContent.trim(),
      tableWidth: Math.round(document.querySelector('.table-app')?.getBoundingClientRect().width || 0),
      tableContainerWidth: Math.round(document.querySelector('.table-responsive')?.getBoundingClientRect().width || 0)
    }));

    await page.goto(base + '/reportes', { waitUntil: 'networkidle' });
    results[viewport.name].reportes = await page.evaluate(() => ({
      horizontalOverflow: document.documentElement.scrollWidth > document.documentElement.clientWidth + 1,
      rows: document.querySelectorAll('.table-app tbody tr').length,
      stats: Array.from(document.querySelectorAll('.stat-value')).map((el) => el.textContent.trim()),
      filtersLabel: document.querySelector('.content-card-header p')?.textContent.trim()
    }));

    results[viewport.name].consoleErrors = errors;
    await page.close();
  }

  console.log(JSON.stringify(results, null, 2));
  await browser.close();
})();
