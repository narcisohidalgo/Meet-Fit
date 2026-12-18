import { expect, test } from '@playwright/test';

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

test.beforeEach(async ({ context }) => {
    await aislar(context);
});

test('publicar, filtrar, reservar y liberar una plaza desde el navegador', async ({ browser, page }) => {
    await iniciarSesion(page, 'organiza');
    await page.goto('/crear');
    await page.getByLabel('Actividad', { exact: true }).selectOption({ label: 'Entrenamiento E2E' });
    await page.getByLabel('Provincia', { exact: true }).selectOption({ label: 'Provincia E2E' });
    await page.getByLabel('Municipio', { exact: true }).selectOption({ label: 'Municipio E2E' });
    await page.getByLabel('Lugar', { exact: true }).selectOption({ label: 'Pista E2E' });
    await page.getByLabel('Fecha', { exact: true }).fill('2030-07-14');
    await page.getByLabel('Hora', { exact: true }).fill('17:30');
    await page.getByLabel('Aforo', { exact: true }).fill('1');
    await page.getByRole('main').getByRole('button', { name: 'Crear actividad' }).click();
    await expect(page).toHaveURL(/\/misactividades$/);
    await expect(page.getByRole('article').filter({ hasText: '2030-07-14' })).toBeVisible();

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
        const partido = (pagina) => pagina.getByRole('article').filter({ hasText: '2030-07-14' });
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
    } finally {
        await reserva.close();
        await espera.close();
    }
});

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

    await page.goto(enlace[0]);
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
        await expect.poll(() => teselas).toBeGreaterThan(0);
        await expect(page.getByRole('link', { name: /OpenStreetMap/ })).toBeVisible();
    });
});
