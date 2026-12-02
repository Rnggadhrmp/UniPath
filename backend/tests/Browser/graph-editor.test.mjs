import assert from 'node:assert/strict';
import { existsSync } from 'node:fs';
import { readFile } from 'node:fs/promises';
import { test } from 'node:test';
import { chromium } from 'playwright-core';

const script = await readFile(new URL('../../resources/js/graph-editor.js', import.meta.url), 'utf8');
const executablePath = [
    process.env.UNIPATH_ADMIN_QA_EXECUTABLE,
    'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
    'C:/Program Files/Microsoft/Edge/Application/msedge.exe',
    'C:/Program Files/Google/Chrome/Application/chrome.exe',
].find(path => path && existsSync(path));

const nodes = [
    { id: 1, code: 'A', node_type: 'stairs', x_normalized: 0.25, y_normalized: 0.25 },
    { id: 2, code: 'B', node_type: 'lift', x_normalized: 0.5, y_normalized: 0.25 },
    { id: 3, code: 'C', node_type: 'corridor', x_normalized: 0.75, y_normalized: 0.25 },
];
const edges = [{ id: 9, source_node_id: 1, target_node_id: 2, connection_type: 'corridor', is_bidirectional: false, distance_meters: '3.000' }];
const choice = name => `<select name="${name}"><option value=""></option>${nodes.map(n => `<option value="${n.id}">${n.code}</option>`).join('')}</select>`;
const html = `<main id="graph-editor">
    <script type="application/json" data-graph>${JSON.stringify({ nodes, edges })}</script>
    <button data-pan></button><button data-inspect></button>
    <button data-mode="node"></button><button data-mode="edge"></button><button data-zoom="1.25"></button>
    <div style="width:100%;max-width:400px;height:340px;overflow:auto">
        <svg style="display:block;width:100%;height:320px" viewBox="0 0 800 400" preserveAspectRatio="xMidYMid meet">
            <rect width="800" height="400" fill="white" /><g data-edges></g><g data-nodes></g>
        </svg>
    </div>
    <form action="http://editor.invalid/save">
        <input name="kind"><input name="id"><p data-context></p><select data-select><option></option></select>
        <fieldset data-fields="node"><input name="code" required>
            <select name="node_type"><option>corridor</option><option>stairs</option><option>lift</option></select>
            <select name="room_id"><option></option></select>
            <input type="number" name="x_normalized" min="0" max="1" step="0.000001">
            <input type="number" name="y_normalized" min="0" max="1" step="0.000001">
        </fieldset>
        <fieldset data-fields="edge">${choice('source_node_id')}${choice('target_node_id')}
            <button type="button" data-endpoint="source_node_id"></button>
            <button type="button" data-endpoint="target_node_id"></button>
            <select name="connection_type"><option>corridor</option></select>
            <input name="distance_meters">
            <select name="is_bidirectional"><option value="0">Satu arah</option><option value="1">Dua arah</option></select>
        </fieldset>
        <p data-connection></p><p data-feedback></p><button data-save>Simpan</button><button type="button" data-reset></button>
    </form>
</main>`;

test('Editor mengikat koordinat ke gambar dan memperbarui ujung koneksi sebelum Simpan', { skip: !executablePath && 'Edge atau Chrome tidak tersedia.' }, async () => {
    const browser = await chromium.launch({ executablePath, headless: true });
    try {
        const page = await browser.newPage({ viewport: { width: 1100, height: 850 }, deviceScaleFactor: 2 });
        let saves = 0;
        await page.route('**/*', route => {
            if (route.request().url() === 'http://editor.invalid/save') {
                saves++;
                return route.fulfill({ status: 409, contentType: 'application/json', body: '{}' });
            }
            return route.abort();
        });
        await page.setContent(html);
        await page.addScriptTag({ content: script });

        const screenPoint = (x, y) => page.locator('svg').evaluate((svg, [x, y]) => {
            const point = new DOMPoint(x, y).matrixTransform(svg.getScreenCTM());
            return [point.x, point.y];
        }, [x, y]);
        const clickMap = async (x, y) => page.mouse.click(...await screenPoint(x, y));
        const field = name => page.locator(`[name="${name}"]`);

        await page.locator('[data-mode="node"]').click();
        await clickMap(200, -40);
        assert.equal(await field('x_normalized').inputValue(), '');
        assert.match(await page.locator('[data-feedback]').innerText(), /di dalam gambar/);
        await clickMap(200, 300);
        assert.equal(await field('x_normalized').inputValue(), '0.250000');
        assert.equal(await field('y_normalized').inputValue(), '0.750000');
        await page.setViewportSize({ width: 336, height: 850 });
        await clickMap(0, 400);
        assert.equal(await field('x_normalized').inputValue(), '0.000000');
        assert.equal(await field('y_normalized').inputValue(), '1.000000');
        await page.locator('[data-zoom]').click();
        await clickMap(200, 300);
        assert.equal(await field('x_normalized').inputValue(), '0.250000');
        assert.equal(await field('y_normalized').inputValue(), '0.750000');

        await page.locator('[data-pan]').click();
        const [panX, panY] = await screenPoint(300, 240);
        await page.mouse.move(panX, panY);
        await page.mouse.down();
        await page.mouse.move(panX - 32, panY, { steps: 4 });
        await page.mouse.up();
        assert.ok(await page.locator('svg').evaluate(svg => svg.parentElement.scrollLeft) > 0);
        await page.locator('[data-inspect]').click();
        await clickMap(200, 300);
        assert.equal(await field('x_normalized').inputValue(), '0.250000');
        assert.equal(await field('y_normalized').inputValue(), '0.750000');

        page.on('dialog', dialog => dialog.accept());
        await page.locator('[data-select]').selectOption('node:3');
        await page.mouse.move(...await screenPoint(600, 100));
        await page.mouse.down();
        const [dragX, dragY] = await screenPoint(600, 440);
        await page.mouse.move(dragX, dragY, { steps: 6 });
        await page.mouse.up();
        assert.equal(await field('id').inputValue(), '3');
        assert.equal(await field('y_normalized').inputValue(), '1.000000');
        assert.equal(saves, 0);

        await page.locator('[data-mode="edge"]').click();
        await clickMap(200, 100);
        await clickMap(400, 100);
        assert.equal(await field('source_node_id').inputValue(), '1');
        assert.equal(await field('target_node_id').inputValue(), '2');
        await page.locator('[data-select]').selectOption('edge:9');
        assert.equal(await page.locator('polygon[data-key="node:1"]').count(), 1);
        assert.equal(await page.locator('rect[data-key="node:2"]').count(), 1);
        await page.locator('[data-endpoint="target_node_id"]').click();
        await clickMap(600, 100);
        assert.equal(await field('id').inputValue(), '9');
        assert.equal(await field('source_node_id').inputValue(), '1');
        assert.equal(await field('target_node_id').inputValue(), '3');
        assert.equal(await field('is_bidirectional').inputValue(), '0');
        const pickSource = page.locator('[data-endpoint="source_node_id"]');
        await pickSource.click();
        assert.equal(await pickSource.getAttribute('aria-pressed'), 'true');
        assert.match(await page.locator('[data-feedback]').innerText(), /Pilih titik asal/);
        await clickMap(400, 100);
        assert.equal(await field('kind').inputValue(), 'edge');
        assert.equal(await field('id').inputValue(), '9');
        assert.equal(await field('source_node_id').inputValue(), '2');
        assert.equal(await field('target_node_id').inputValue(), '3');
        assert.equal(saves, 0);
        await page.locator('[data-save]').click();
        await page.waitForFunction(() => document.querySelector('[data-feedback]').textContent.includes('Graf berubah'));
        assert.equal(saves, 1);
        assert.ok(await page.locator('[data-save]').isDisabled());
        await pickSource.click();
        assert.match(await page.locator('[data-feedback]').innerText(), /Graf berubah/);
        assert.ok(await page.locator('[data-save]').isDisabled());
    } finally {
        await browser.close();
    }
});
