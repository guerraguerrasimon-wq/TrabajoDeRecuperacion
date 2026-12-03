/**
 * Captura de evidencias reales del Plan de Mejoramiento ADSO.
 *
 * Requiere:
 *   - Servidor PHP en http://127.0.0.1:8000
 *   - MySQL con la base plan_mejora_adso importada
 *   - Dependencias de tools/ instaladas (Playwright + Chrome)
 *
 * Ejecutar desde tools/:
 *   node capture_evidence.js
 */

const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const BASE = 'http://127.0.0.1:8000';
const API_KEY = 'plan-mejora-adso-api-key-2026';
const EVIDENCE = path.resolve(__dirname, '..', 'evidencias');

const DOC_CRUD = '9988776655';
const DOC_INTEGRATION = '9988776644';

const manifest = [];
let browser;

function ensureDir(dir) {
  fs.mkdirSync(path.join(EVIDENCE, dir), { recursive: true });
}

async function shot(page, relativePath, options = {}) {
  const target = path.join(EVIDENCE, relativePath);
  ensureDir(path.dirname(relativePath));
  await page.screenshot({ path: target, fullPage: true, ...options });
  const size = fs.statSync(target).size;
  manifest.push({ file: relativePath, bytes: size, captured_at: new Date().toISOString() });
  console.log(`Captura: ${relativePath} (${size} bytes)`);
}

async function goto(page, route) {
  await page.goto(BASE + route, { waitUntil: 'networkidle' });
}

async function submitAndWait(page, selector) {
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'networkidle' }),
    page.click(selector),
  ]);
}

async function cleanupDatabase() {
  const response = await fetch(BASE + '/api/aprendices?per_page=100', {
    headers: { Accept: 'application/json' },
  });
  const json = await response.json();
  const leftovers = (json.data || []).filter((item) => [DOC_CRUD, DOC_INTEGRATION].includes(item.documento));

  for (const item of leftovers) {
    await fetch(`${BASE}/api/aprendices/${item.id}`, {
      method: 'DELETE',
      headers: { 'X-API-Key': API_KEY, Accept: 'application/json' },
    });
  }

  console.log(`Limpieza previa: ${leftovers.length} registro(s) temporal(es) eliminado(s).`);
}

(async () => {
  // ---------------------------------------------------------------
  // Preparación
  // ---------------------------------------------------------------
  browser = await chromium.launch({ channel: 'chrome', headless: true });
  const context = await browser.newContext({
    viewport: { width: 1440, height: 1000 },
    deviceScaleFactor: 1,
    locale: 'es-CO',
  });
  const page = await context.newPage();

  await cleanupDatabase();

  // ---------------------------------------------------------------
  // ACTIVIDAD 1 · AUTENTICACIÓN
  // ---------------------------------------------------------------
  await goto(page, '/login');
  await shot(page, '01_autenticacion/01_pantalla_login.png');

  const loginSubmit = 'form[action$="/login"] button[type=submit]';

  // Validación del servidor con el formulario vacío.
  await submitAndWait(page, loginSubmit);
  await shot(page, '01_autenticacion/02_validacion_servidor.png');

  // Credenciales incorrectas.
  await page.fill('#email', 'admin@sena.edu.co');
  await page.fill('#password', 'ClaveIncorrecta*');
  await submitAndWait(page, loginSubmit);
  await shot(page, '01_autenticacion/03_credenciales_incorrectas.png');

  // Inicio de sesión válido.
  await page.fill('#email', 'admin@sena.edu.co');
  await page.fill('#password', 'Admin123*');
  await submitAndWait(page, loginSubmit);
  await page.waitForFunction(() => {
    const target = document.querySelector('[data-api-health-result]');
    return target && target.textContent.includes('API en línea');
  });
  await shot(page, '01_autenticacion/04_dashboard_sesion_iniciada.png');

  // ---------------------------------------------------------------
  // ACTIVIDAD 2 · CRUD
  // ---------------------------------------------------------------
  await goto(page, '/aprendices');
  await shot(page, '02_crud/01_listado_registros.png');

  await goto(page, '/aprendices?estado=Inactivo');
  await shot(page, '02_crud/02_filtro_estado_inactivo.png');

  await goto(page, '/aprendices/create');
  await shot(page, '02_crud/03_formulario_creacion.png');

  const aprendizSubmit = '.content-card form[method="post"] button[type=submit]';

  // Validaciones del servidor: campos vacíos.
  await submitAndWait(page, aprendizSubmit);
  await shot(page, '02_crud/04_validacion_campos_obligatorios.png');

  // Creación real de un registro temporal.
  await page.fill('#documento', DOC_CRUD);
  await page.fill('#nombre', 'Aprendiz Evidencia');
  await page.fill('#correo', 'aprendiz.evidencia@correo.com');
  await page.fill('#programa', 'ADSO');
  await page.click('label[for="estado_activo"]');
  await submitAndWait(page, aprendizSubmit);
  await shot(page, '02_crud/05_registro_creado.png');

  const crudId = Number(page.url().match(/(\d+)$/)[1]);

  // Edición del registro.
  await goto(page, `/aprendices/${crudId}/edit`);
  await shot(page, '02_crud/06_formulario_edicion.png');

  await page.fill('#nombre', 'Aprendiz Evidencia Actualizado');
  await page.fill('#correo', 'aprendiz.evidencia.actualizado@correo.com');
  await page.click('label[for="estado_inactivo"]');
  await submitAndWait(page, aprendizSubmit);
  await shot(page, '02_crud/07_registro_actualizado.png');

  // Confirmación de eliminación (modal Bootstrap).
  await goto(page, `/aprendices?search=${DOC_CRUD}`);
  await page.click('button[data-bs-target="#deleteModal"]');
  await page.waitForSelector('#deleteModal.show');
  await shot(page, '02_crud/08_confirmacion_eliminacion.png', { fullPage: false });
  await page.click('#deleteModal .btn-soft');

  // Estado vacío con filtros sin coincidencias.
  await goto(page, '/aprendices?search=ZZZ_NO_EXISTE_999');
  await shot(page, '02_crud/09_estado_vacio_filtro.png');

  // Error 404 del CRUD web.
  await goto(page, '/aprendices/999999');
  await shot(page, '02_crud/10_error_404.png');

  // Eliminación efectiva del registro temporal.
  await goto(page, `/aprendices?search=${DOC_CRUD}`);
  await page.click('button[data-bs-target="#deleteModal"]');
  await page.waitForSelector('#deleteModal.show');
  await submitAndWait(page, '#deleteModal button[type=submit]');
  console.log(`Registro CRUD ${crudId} eliminado tras las capturas.`);

  // ---------------------------------------------------------------
  // ACTIVIDAD 3 · API REST
  // ---------------------------------------------------------------
  await goto(page, '/api/aprendices?per_page=5');
  await shot(page, '03_api/01_listado_json.png');

  await goto(page, '/api/aprendices/1');
  await shot(page, '03_api/02_detalle_json.png');

  await goto(page, '/api/aprendices/999999');
  await shot(page, '03_api/03_error_404_json.png');

  const newmanReport = path.join(EVIDENCE, '03_api', 'newman-reporte.html');
  if (fs.existsSync(newmanReport)) {
    await page.goto('file:///' + newmanReport.replace(/\\/g, '/'), { waitUntil: 'load' });
    await page.waitForTimeout(1200);
    await page.screenshot({
      path: path.join(EVIDENCE, '03_api/04_newman_resumen.png'),
      fullPage: false,
    });
    manifest.push({
      file: '03_api/04_newman_resumen.png',
      bytes: fs.statSync(path.join(EVIDENCE, '03_api/04_newman_resumen.png')).size,
      captured_at: new Date().toISOString(),
    });
    console.log('Captura: 03_api/04_newman_resumen.png');
  } else {
    console.warn('No existe newman-reporte.html; ejecuta primero Newman.');
  }

  // ---------------------------------------------------------------
  // ACTIVIDAD 4 · INTEGRACIÓN WEB + API + MySQL
  // ---------------------------------------------------------------
  await goto(page, '/dashboard');
  await page.waitForFunction(() => {
    const target = document.querySelector('[data-api-health-result]');
    return target && target.textContent.includes('API en línea');
  });
  const apiCard = page.locator('[data-api-health]');
  await apiCard.screenshot({ path: path.join(EVIDENCE, '04_integracion/01_dashboard_estado_api.png') });
  manifest.push({
    file: '04_integracion/01_dashboard_estado_api.png',
    bytes: fs.statSync(path.join(EVIDENCE, '04_integracion/01_dashboard_estado_api.png')).size,
    captured_at: new Date().toISOString(),
  });
  console.log('Captura: 04_integracion/01_dashboard_estado_api.png');

  // Un registro creado por la API aparece en la interfaz web.
  const apiCreate = await fetch(BASE + '/api/aprendices', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      'X-API-Key': API_KEY,
    },
    body: JSON.stringify({
      documento: DOC_INTEGRATION,
      nombre: 'Integración API Evidencia',
      correo: 'integracion.evidencia@correo.com',
      programa: 'Análisis y Desarrollo de Software',
      estado: 'Activo',
    }),
  });
  const apiCreated = await apiCreate.json();
  if (!apiCreate.ok) {
    throw new Error('No se pudo crear el registro de integración: ' + JSON.stringify(apiCreated));
  }
  const integrationId = apiCreated.data.id;

  await goto(page, `/aprendices/${integrationId}`);
  await shot(page, '04_integracion/02_registro_creado_por_api_en_web.png');

  // Verificación del mismo registro contra la API desde la vista web.
  await page.click('[data-api-consulta]');
  await page.waitForFunction(() => {
    const box = document.getElementById('apiResponse');
    return box && !box.classList.contains('empty') && box.textContent.includes('documento');
  });
  await shot(page, '04_integracion/03_verificacion_json_desde_web.png');

  // Limpieza del registro de integración.
  const apiDelete = await fetch(`${BASE}/api/aprendices/${integrationId}`, {
    method: 'DELETE',
    headers: { 'X-API-Key': API_KEY, Accept: 'application/json' },
  });
  console.log(`Registro de integración ${integrationId} eliminado: HTTP ${apiDelete.status}.`);

  // ---------------------------------------------------------------
  // ACTIVIDAD 5 · REPORTES
  // ---------------------------------------------------------------
  await goto(page, '/reportes');
  await shot(page, '05_reportes/01_reporte_general.png');

  await goto(page, '/reportes?estado=Inactivo');
  await shot(page, '05_reportes/02_reporte_filtrado.png');

  await goto(page, '/reportes/imprimir?estado=Inactivo');
  await page.emulateMedia({ media: 'print' });
  await shot(page, '05_reportes/03_vista_impresion.png');
  await page.pdf({
    path: path.join(EVIDENCE, '05_reportes/04_reporte_aprendices.pdf'),
    format: 'A4',
    printBackground: true,
    margin: { top: '12mm', bottom: '12mm', left: '10mm', right: '10mm' },
  });
  manifest.push({
    file: '05_reportes/04_reporte_aprendices.pdf',
    bytes: fs.statSync(path.join(EVIDENCE, '05_reportes/04_reporte_aprendices.pdf')).size,
    captured_at: new Date().toISOString(),
  });
  console.log('Captura: 05_reportes/04_reporte_aprendices.pdf');
  await page.emulateMedia({ media: 'screen' });

  // Exportación CSV real, descargada con la sesión autenticada.
  const csvResponse = await context.request.get(BASE + '/reportes/exportar?estado=Inactivo');
  if (!csvResponse.ok()) {
    throw new Error('La exportación CSV falló: HTTP ' + csvResponse.status());
  }
  fs.writeFileSync(path.join(EVIDENCE, '05_reportes/05_reporte_exportado.csv'), await csvResponse.body());
  manifest.push({
    file: '05_reportes/05_reporte_exportado.csv',
    bytes: fs.statSync(path.join(EVIDENCE, '05_reportes/05_reporte_exportado.csv')).size,
    captured_at: new Date().toISOString(),
  });
  console.log('Captura: 05_reportes/05_reporte_exportado.csv');

  // ---------------------------------------------------------------
  // ACTIVIDAD 6 · CONTRATO MÓVIL (respuesta real consumida por Kotlin)
  // ---------------------------------------------------------------
  const mobile = await browser.newContext({
    viewport: { width: 390, height: 844 },
    deviceScaleFactor: 2,
    isMobile: true,
    locale: 'es-CO',
  });
  const mobilePage = await mobile.newPage();
  await mobilePage.goto(BASE + '/api/aprendices?estado=Activo&per_page=5', { waitUntil: 'networkidle' });
  await shot(mobilePage, '06_movil/01_respuesta_api_consumida_android.png');
  await mobile.close();

  // ---------------------------------------------------------------
  // Cierre de sesión (vuelve al login con mensaje de confirmación)
  // ---------------------------------------------------------------
  await goto(page, '/dashboard');
  await submitAndWait(page, 'form[action$="/logout"] button[type=submit]');
  await shot(page, '01_autenticacion/05_cierre_sesion_confirmado.png');

  // ---------------------------------------------------------------
  // Manifiesto de capturas
  // ---------------------------------------------------------------
  fs.writeFileSync(
    path.join(EVIDENCE, 'capturas.json'),
    JSON.stringify(
      {
        generated_at: new Date().toISOString(),
        base_url: BASE,
        total_files: manifest.length,
        files: manifest,
      },
      null,
      2
    )
  );

  console.log(`\nEvidencias generadas: ${manifest.length} archivos en ${EVIDENCE}`);
  await browser.close();
})().catch(async (error) => {
  console.error('\nError durante las capturas:', error);
  if (browser) {
    await browser.close();
  }
  process.exit(1);
});
