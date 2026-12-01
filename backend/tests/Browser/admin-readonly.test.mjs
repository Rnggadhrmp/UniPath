import assert from 'node:assert/strict';
import { after, before, test } from 'node:test';
import { existsSync } from 'node:fs';
import { mkdtemp, rm } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { chromium } from 'playwright-core';

const adminUrl = process.env.UNIPATH_ADMIN_URL ?? 'http://UniPath.test/backend/public/admin';
const viewportWidths = [1440, 1024, 768, 390];
const resourcesWithErrors = [];
const consoleErrors = [];
const pageErrors = [];

let context;
let page;
let ownedProfile;
let routes;

function findBrowserExecutable() {
    const candidates = [
        process.env.UNIPATH_ADMIN_QA_EXECUTABLE,
        'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
        'C:/Program Files/Microsoft/Edge/Application/msedge.exe',
        'C:/Program Files/Google/Chrome/Application/chrome.exe',
    ].filter(Boolean);

    return candidates.find((candidate) => existsSync(candidate));
}

async function openPage(url) {
    const response = await page.goto(url, { waitUntil: 'networkidle', timeout: 30_000 });
    assert.equal(response?.status(), 200, `Halaman ${new URL(url).pathname} tidak merespons HTTP 200.`);

    return response;
}

before(async () => {
    const executablePath = findBrowserExecutable();
    assert.ok(executablePath, 'Edge/Chrome tidak ditemukan; atur UNIPATH_ADMIN_QA_EXECUTABLE.');

    let profileDirectory = process.env.UNIPATH_ADMIN_QA_PROFILE;
    if (!profileDirectory) {
        profileDirectory = await mkdtemp(join(tmpdir(), 'unipath-admin-qa-'));
        ownedProfile = profileDirectory;
    }

    context = await chromium.launchPersistentContext(profileDirectory, {
        executablePath,
        headless: false,
        viewport: { width: 1440, height: 900 },
        args: ['--no-first-run'],
    });

    page = context.pages()[0] ?? await context.newPage();
    page.on('console', (message) => {
        if (message.type() === 'error') {
            consoleErrors.push(message.text().slice(0, 200));
        }
    });
    page.on('pageerror', (error) => pageErrors.push(error.message.slice(0, 200)));
    page.on('response', (response) => {
        if (response.status() >= 400 && ['font', 'script', 'stylesheet'].includes(response.request().resourceType())) {
            resourcesWithErrors.push({
                status: response.status(),
                type: response.request().resourceType(),
                path: new URL(response.url()).pathname,
            });
        }
    });

    await page.goto(adminUrl, { waitUntil: 'domcontentloaded', timeout: 30_000 });
    if (new URL(page.url()).pathname.endsWith('/login')) {
        console.log('Silakan login langsung di jendela browser QA. Runner hanya akan membaca halaman Admin.');

        const deadline = Date.now() + 10 * 60 * 1000;
        while (Date.now() < deadline && new URL(page.url()).pathname.endsWith('/login')) {
            await page.waitForTimeout(1000);
        }
    }

    assert.ok(!new URL(page.url()).pathname.endsWith('/login'), 'Login Admin belum selesai pada browser QA.');
    await openPage(adminUrl);
    assert.equal((await page.locator('h1').first().innerText()).trim(), 'Ringkasan kampus');

    const links = await page.locator('a[href]').evaluateAll((anchors) => anchors.map((anchor) => anchor.href));
    const origin = new URL(adminUrl).origin;
    const pathFor = (suffix) => links.find((href) => {
        const url = new URL(href);
        return url.origin === origin && url.pathname.endsWith(suffix);
    });

    routes = new Map([
        ['dashboard', adminUrl],
        ['buildings', pathFor('/admin/buildings')],
        ['reports', pathFor('/admin/reports')],
        ['reservations', pathFor('/admin/reservations')],
        ['schedules', pathFor('/admin/schedules')],
        ['events', pathFor('/admin/events')],
    ]);

    for (const [name, route] of routes) {
        assert.ok(route, `Tautan halaman ${name} tidak ditemukan di navigasi Admin.`);
    }
});

after(async () => {
    await context?.close();
    if (ownedProfile) {
        await rm(ownedProfile, { recursive: true, force: true });
    }
});

for (const [name, heading] of [
    ['dashboard', 'Ringkasan kampus'],
    ['buildings', 'Gedung'],
    ['reports', 'Pelaporan Kampus'],
    ['reservations', 'Reservasi Ruangan'],
    ['schedules', 'Jadwal Ruangan'],
    ['events', 'Kegiatan Kampus'],
]) {
    test(`Halaman ${heading} tampil pada empat lebar layar tanpa overflow`, async () => {
        for (const width of viewportWidths) {
            await page.setViewportSize({ width, height: 900 });
            await openPage(routes.get(name));

            const state = await page.evaluate(() => ({
                heading: document.querySelector('h1')?.innerText.trim(),
                horizontalOverflow: document.body.scrollWidth > document.documentElement.clientWidth,
                unlabeledFields: [...document.querySelectorAll('input:not([type="hidden"]), select, textarea')]
                    .filter((field) => !field.labels?.length && !field.getAttribute('aria-label') && !field.getAttribute('aria-labelledby')).length,
                unnamedButtons: [...document.querySelectorAll('button')]
                    .filter((button) => !button.innerText.trim() && !button.getAttribute('aria-label') && !button.title).length,
            }));

            assert.equal(state.heading, heading, `Judul halaman tidak sesuai pada lebar ${width}px.`);
            assert.equal(state.horizontalOverflow, false, `Konten melebar dari viewport ${width}px.`);
            assert.equal(state.unlabeledFields, 0, `Ada field tanpa label pada lebar ${width}px.`);
            assert.equal(state.unnamedButtons, 0, `Ada tombol tanpa nama aksesibel pada lebar ${width}px.`);
        }
    });
}

test('Shortcut dashboard membuka daftar dengan filter status yang dipilih', async () => {
    const cases = [
        ['Buka laporan', 'pending_verification'],
        ['Buka pengajuan', 'pending'],
        ['Buka tinjauan', 'reviewing'],
        ['Lihat kegiatan terbit', 'published'],
    ];

    await openPage(routes.get('dashboard'));
    const dashboardLinks = await page.locator('a[href]').evaluateAll((anchors) => anchors.map((anchor) => anchor.href));
    for (const [label, expectedStatus] of cases) {
        const href = dashboardLinks.find((candidate) => new URL(candidate).searchParams.get('status') === expectedStatus
            && new URL(candidate).origin === new URL(adminUrl).origin);
        assert.ok(href, `Shortcut ${label} tidak tersedia.`);

        const response = await openPage(new URL(href, adminUrl).toString());
        assert.equal(response.status(), 200);
        assert.equal(new URL(page.url()).searchParams.get('status'), expectedStatus);
        assert.equal(await page.locator('[name="status"]').first().inputValue(), expectedStatus);
    }
});

test('Tidak ada error JavaScript atau font, CSS, dan JavaScript yang gagal dimuat', async () => {
    assert.deepEqual(consoleErrors, []);
    assert.deepEqual(pageErrors, []);
    assert.deepEqual(resourcesWithErrors, []);
});
