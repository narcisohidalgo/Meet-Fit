import { expect, test } from '@playwright/test';

// Usa Chrome for Testing completo, incluido en la imagen de Playwright.
test.use({ channel: 'chromium' });

const app = 'http://localhost:8000';
const mailpit = 'http://mailpit:8025';
const clave = 'frase ficticia para pruebas Docker';

async function aislar(contexto) {
    await contexto.route('**/*', (ruta) => {
        if (new URL(ruta.request().url()).origin === app) return ruta.continue();
        return ruta.abort();
    });
}

async function iniciarSesion(pagina, alias, contrasena = clave) {
    await pagina.goto('/login');
    await pagina.locator('#email').fill(alias + '@meetfit.test');
    await pagina.locator('#password').fill(contrasena);
    await pagina.getByRole('button', { name: 'Iniciar sesión' }).click();
    await expect(pagina).toHaveURL(/\/home$/);
}

async function abrirCreacion(page) {
    await page.goto('/crear');
    await page.getByLabel('Actividad', { exact: true }).selectOption({ label: 'Entrenamiento E2E' });
    await page.getByLabel('Provincia', { exact: true }).selectOption({ label: 'Provincia E2E' });
    await page.getByLabel('Municipio', { exact: true }).selectOption({ label: 'Municipio E2E' });
    await page.getByLabel('Lugar', { exact: true }).selectOption({ label: 'Pista E2E' });
}

test.beforeEach(async ({ context }) => {
    await aislar(context);
});

test('publicar, filtrar, reservar y liberar una plaza desde el navegador', async ({ browser, page, request }) => {
    await iniciarSesion(page, 'organiza');
    await abrirCreacion(page);
    await page.getByLabel('Fecha', { exact: true }).fill('2030-07-14');
    await page.getByLabel('Hora', { exact: true }).fill('17:30');
    await page.getByLabel('Aforo', { exact: true }).fill('1');
    await page.getByRole('main').getByRole('button', { name: 'Crear actividad' }).click();
    await expect(page).toHaveURL(/\/misactividades$/);
    await expect(page.getByRole('article').filter({ hasText: '14/07/2030 · 17:30' })).toBeVisible();

    const reserva = await browser.newContext({ baseURL: app });
    const espera = await browser.newContext({ baseURL: app });
    try {
        await aislar(reserva);
        await aislar(espera);
        const primero = await reserva.newPage();
        const segundo = await espera.newPage();
        await iniciarSesion(primero, 'reserva');
        await primero.goto('/todasactividades');
        await primero.getByLabel('Día exacto').fill('2030-07-14');
        await primero.getByRole('button', { name: 'Buscar actividades' }).click();
        await expect(primero.getByRole('article')).toHaveCount(1);
        await primero.getByRole('button', { name: 'Unirse', exact: true }).click();
        const partido = (pagina) => pagina.getByRole('article').filter({ hasText: '14/07/2030 · 17:30' });
        await expect(partido(primero)).toContainText('Inscripción confirmada');

        await iniciarSesion(segundo, 'espera');
        await segundo.goto('/todasactividades?dia=2030-07-14');
        await partido(segundo).getByRole('button', { name: 'Entrar en lista de espera' }).click();
        await expect(partido(segundo)).toContainText('En lista de espera');

        await primero.goto('/actividades_usuario');
        await partido(primero).getByRole('button', { name: 'Cancelar inscripción' }).click();
        await expect(primero.getByText('Todavía no tienes inscripciones.')).toBeVisible();

        await segundo.goto('/actividades_usuario');
        await expect(partido(segundo)).toContainText('Confirmada');
        await expect(partido(segundo)).not.toContainText('En lista de espera');

        await primero.goto('/todasactividades?dia=2030-07-14');
        await partido(primero).getByRole('button', { name: 'Entrar en lista de espera' }).click();
        await expect(partido(primero)).toContainText('En lista de espera');
        await partido(page).getByText('Eliminar actividad', { exact: true }).click();
        await partido(page).getByRole('button', { name: 'Confirmar eliminación' }).click();
        await expect(page.getByText('Actividad eliminada correctamente')).toBeVisible();
        for (const [pagina, alias] of [[primero, 'reserva'], [segundo, 'espera']]) {
            await pagina.goto('/actividades_usuario');
            await expect(partido(pagina)).toHaveCount(0);
            const respuesta = await request.get(mailpit + '/api/v1/search', {
                params: { query: 'to:"' + alias + '@meetfit.test"' },
            });
            const { messages } = await respuesta.json();
            expect(messages.filter(m => m.Subject === 'Actividad cancelada · Meet&Fit')).toHaveLength(1);
        }
    } finally {
        await reserva.close();
        await espera.close();
    }
});

for (const movil of [false, true]) {
    test.describe('Hora en Chrome · ' + (movil ? 'móvil' : 'escritorio'), () => {
        test.use({
            locale: 'es-ES',
            viewport: movil ? { width: 390, height: 844 } : { width: 1366, height: 768 },
            isMobile: movil,
            hasTouch: movil,
        });

        test('crear y editar con precisión de minutos', async ({ page }) => {
            const dia = movil ? '16' : '15';
            await iniciarSesion(page, 'organiza');
            await abrirCreacion(page);
            const hora = page.getByLabel('Hora', { exact: true });
            await expect(hora).toHaveAttribute('type', 'time');
            await expect(hora).toHaveAttribute('step', '60');
            await expect(hora).toHaveValue('');
            await page.getByLabel('Fecha', { exact: true }).fill('2030-07-' + dia);
            await hora.fill('09:07');
            await page.getByRole('main').getByRole('button', { name: 'Crear actividad' }).click();
            const tarjeta = page.getByRole('article').filter({ hasText: dia + '/07/2030' });
            await expect(tarjeta).toContainText('09:07');
            await tarjeta.getByRole('link', { name: 'Editar' }).click();
            await expect(hora).toHaveValue('09:07');
            await expect(hora).toHaveAttribute('step', '60');
            expect(await hora.evaluate(input => {
                for (let minuto = 0; minuto < 60; minuto++) {
                    input.value = '09:' + String(minuto).padStart(2, '0');
                    if (!input.validity.valid) return false;
                }
                input.value = '09:07:45';
                return input.validity.stepMismatch;
            })).toBe(true);
            await hora.fill('23:59');
            await page.getByRole('button', { name: 'Guardar cambios' }).click();
            await expect(tarjeta).toContainText('23:59');
            await tarjeta.getByRole('link', { name: 'Editar' }).click();
            await expect(hora).toHaveValue('23:59');
        });
    });
}

test('recuperar una cuenta mediante el enlace capturado por Mailpit', async ({ page, request }) => {
    const correo = 'recuperacion@meetfit.test';
    const nueva = 'nueva frase ficticia de recuperación';
    await page.goto('/password/reset');
    await page.locator('#email').fill(correo);
    await page.getByRole('button', { name: 'Enviar enlace de recuperación' }).click();
    await expect(page.getByText('Si existe una cuenta con ese correo', { exact: false })).toBeVisible();

    let mensajeId;
    await expect.poll(async () => {
        const respuesta = await request.get(mailpit + '/api/v1/search', { params: { query: 'to:"' + correo + '"' } });
        const { messages } = await respuesta.json();
        mensajeId = messages.find((mensaje) => mensaje.Subject.startsWith('Restablece tu contraseña'))?.ID;
        return Boolean(mensajeId);
    }).toBe(true);

    const mensaje = await request.get(mailpit + '/api/v1/message/' + mensajeId);
    const { Text } = await mensaje.json();
    const enlace = Text.match(/http:\/\/localhost:8000\/password\/reset\/[a-f0-9]{64}\?email=[^\s)]+/);
    if (!enlace) throw new Error('Mailpit no contenía un enlace de recuperación local.');

    expect(Text).toContain('Si no funciona el botón');
    expect(Text).toContain('Todos los derechos reservados.');
    await page.goto(enlace[0]);
    await expect(page.locator('#password')).toHaveAccessibleDescription('Usa al menos 12 caracteres.');
    await page.locator('#password').fill(nueva);
    await page.locator('#password-confirm').fill(nueva);
    await page.getByRole('button', { name: 'Restablecer contraseña' }).click();
    await expect(page).toHaveURL(/\/home$/);

    await page.context().clearCookies();
    await iniciarSesion(page, 'recuperacion', nueva);
});

test.describe('catálogo móvil', () => {
    test.use({
        viewport: { width: 390, height: 844 },
        isMobile: true,
        hasTouch: true,
        geolocation: { latitude: 37.89, longitude: -4.77 },
        permissions: ['geolocation'],
    });

    test('el mapa y la ubicación requieren acciones explícitas', async ({ page, context }) => {
        let teselas = 0;
        const pixel = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRuoAAAAASUVORK5CYII=', 'base64');
        await context.route('https://tile.openstreetmap.org/**', async (ruta) => {
            teselas++;
            await ruta.fulfill({ contentType: 'image/png', body: pixel });
        });

        await page.goto('/todasactividades?dia=2030-06-15');
        const mapa = page.getByRole('region', { name: 'Mapa de lugares deportivos' });
        const ubicacion = page.getByRole('button', { name: 'Buscar lugar más cercano' });
        await expect(ubicacion).toBeVisible();
        await expect(mapa).toBeHidden();
        expect(teselas).toBe(0);
        const ajustado = await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth);
        expect(ajustado).toBe(true);

        await ubicacion.click();
        await expect(page.locator('[data-estado-ubicacion]')).toContainText('Lugar más cercano: Pista E2E');
        expect(teselas).toBe(0);
        await page.getByRole('button', { name: 'Cargar mapa' }).click();
        await expect(mapa).toBeVisible();
        await expect(mapa.getByRole('button', { name: 'Acercar' })).toBeVisible();
        await expect(mapa.getByRole('button', { name: 'Alejar' })).toBeVisible();
        await mapa.getByRole('button', { name: 'Pista E2E' }).click();
        await mapa.getByRole('button', { name: 'Cerrar información del lugar' }).click();
        await expect.poll(() => teselas).toBeGreaterThan(0);
        await expect(page.getByRole('link', { name: /OpenStreetMap/ })).toBeVisible();
    });
});

test('registro, teclado y aislamiento del perfil al cambiar de cuenta', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 812 });
    const correo = 'perfil-' + Date.now() + '@meetfit.test';
    await page.goto('/register');
    await page.getByLabel('Nombre', { exact: true }).fill('Andrea');
    await page.keyboard.press('Tab');
    const apellidos = page.getByLabel('Apellidos (opcional)');
    await expect(apellidos).toBeFocused();
    await expect(apellidos).toHaveAttribute('autocomplete', 'family-name');
    await apellidos.fill('Ríos Gil');
    await page.locator('#email').fill(correo);
    const nueva = page.getByLabel('Nueva contraseña', { exact: true });
    await expect(nueva).toHaveAccessibleDescription('Usa al menos 12 caracteres.');
    await expect(nueva).toHaveAttribute('minlength', '12');
    await nueva.fill(clave);
    await page.locator('#password-confirm').fill(clave);
    await page.keyboard.press('Enter');
    await expect(page).toHaveURL(/\/home$/);

    async function comprobarPerfil(cuenta, apellido) {
        const respuesta = await page.goto('/perfil');
        await expect(apellidos).toHaveValue(apellido);
        await expect(page.locator('main form')).toHaveCount(2);
        for (const formulario of await page.locator('main form').all()) {
            const identificador = formulario.locator('[autocomplete="username"]');
            await expect(identificador).toHaveValue(cuenta);
            await expect(identificador).not.toBeEditable();
            await expect(formulario.getByLabel('Contraseña actual')).toHaveValue('');
        }
        await expect(nueva).toHaveAccessibleDescription('Usa al menos 12 caracteres.');
        expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
        return respuesta.text();
    }

    await comprobarPerfil(correo, 'Ríos Gil');
    await page.context().clearCookies();
    await iniciarSesion(page, 'reserva');
    const html = await comprobarPerfil('reserva@meetfit.test', '');
    expect(html).not.toContain(correo);
    expect(html).not.toContain('Ríos Gil');
});

test('la página de error permite volver al inicio con el teclado', async ({ page }) => {
    await page.setViewportSize({ width: 320, height: 640 });
    const respuesta = await page.goto('/ruta-inexistente');
    expect(respuesta.status()).toBe(404);
    await expect(page.getByRole('heading', { name: 'Página no encontrada' })).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
    await page.keyboard.press('Tab');
    await expect(page.getByRole('link', { name: 'Volver al inicio' })).toBeFocused();
    await page.keyboard.press('Enter');
    await expect(page).toHaveURL(app + '/');
});
