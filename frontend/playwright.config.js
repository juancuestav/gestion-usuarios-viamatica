import { defineConfig, devices } from '@playwright/test'

/**
 * Pruebas de punta a punta contra el stack de Docker (nginx + php-fpm + PostgreSQL),
 * con el Chrome instalado en el equipo. Antes de correr, la base se reinicia con los
 * datos de demostración (e2e/preparacion-global.js).
 *
 *   npx playwright test                 # requiere ./scripts/instalar.sh
 *   CAPTURAS=1 npx playwright test      # además guarda capturas en docs/evidencias/capturas
 */
const URL_BASE = process.env.E2E_URL ?? 'http://localhost:8088'

export default defineConfig({
  testDir: './e2e',
  globalSetup: './e2e/preparacion-global.js',
  // Un solo proceso: la sesión es única por usuario y varias pruebas comparten la base
  workers: 1,
  fullyParallel: false,
  forbidOnly: !!process.env.CI,
  retries: 0,
  timeout: 30_000,
  expect: { timeout: 10_000 },
  reporter: [['list'], ['html', { open: 'never' }]],
  use: {
    baseURL: URL_BASE,
    channel: 'chrome',
    locale: 'es-EC',
    timezoneId: 'America/Guayaquil',
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
  },
  projects: [
    { name: 'sesiones', testMatch: /sesiones\.setup\.js/ },
    {
      name: 'escritorio',
      dependencies: ['sesiones'],
      testIgnore: /movil\.spec\.js/,
      use: { ...devices['Desktop Chrome'], channel: 'chrome', viewport: { width: 1440, height: 900 } },
    },
    {
      name: 'movil',
      dependencies: ['escritorio'],
      testMatch: /movil\.spec\.js/,
      use: { channel: 'chrome', viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true },
    },
  ],
})
