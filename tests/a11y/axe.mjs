// Accessibility check for the main public pages: loads each in Chromium, runs axe-core against
// WCAG 2.1 A and AA, and fails on any serious or critical violation. Also checks that the hero
// video never starts when the visitor prefers reduced motion.
//
// Needs the app running with demo content (php artisan db:seed --class=DemoContentSeeder):
//   BASE_URL=http://127.0.0.1:8000 npm run test:a11y
// CHROMIUM_PATH points Playwright at an existing Chromium instead of its own download.

import { chromium } from 'playwright';
import { AxeBuilder } from '@axe-core/playwright';

const baseUrl = (process.env.BASE_URL ?? 'http://127.0.0.1:8000').replace(/\/$/, '');
const failOn = new Set(['serious', 'critical']);
const pages = [
    '/', '/now', '/blog', '/projects', '/tools',
    // The running tools with inputs, so their results are checked too.
    '/run-tools?km=10&min=50',
    '/run-tools/race-time-predictor?km=10&min=50',
    '/run-tools/split-planner?km=42&m=195&h=3&min=45&faster=2',
    '/contact',
];

const browser = await chromium.launch(process.env.CHROMIUM_PATH ? { executablePath: process.env.CHROMIUM_PATH } : {});
let failures = 0;

async function open(context, path) {
    const page = await context.newPage();
    const response = await page.goto(baseUrl + path, { waitUntil: 'networkidle' });

    if (!response || !response.ok()) {
        throw new Error(`${path} answered ${response?.status() ?? 'nothing'}`);
    }

    return page;
}

try {
    // Reduced motion puts every scroll-reveal and counter in its final state at once (motion.js), so
    // axe measures what a reader actually sees rather than an element caught halfway through a fade.
    const context = await browser.newContext({ viewport: { width: 1280, height: 900 }, reducedMotion: 'reduce' });

    // A post: the first one linked from the blog list.
    const blog = await open(context, '/blog');
    const postPath = await blog.locator('a[href*="/blog/"]').evaluateAll((links) =>
        links.map((link) => new URL(link.href).pathname).find((path) => /^\/blog\/[^/]+$/.test(path)),
    );
    await blog.close();

    if (!postPath) {
        throw new Error('No blog post found on /blog: seed the demo content first.');
    }

    for (const path of [...pages.slice(0, 3), postPath, ...pages.slice(3)]) {
        const page = await open(context, path);
        const { violations } = await new AxeBuilder({ page })
            .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
            .analyze();
        const blocking = violations.filter((violation) => failOn.has(violation.impact));

        console.log(`${blocking.length ? '✗' : '✓'} ${path}${violations.length ? ` (${violations.length} rule(s) flagged, ${blocking.length} serious or critical)` : ''}`);

        for (const violation of violations) {
            const mark = failOn.has(violation.impact) ? 'FAIL' : 'note';
            console.log(`    ${mark} [${violation.impact}] ${violation.id}: ${violation.help}`);
            violation.nodes.slice(0, 5).forEach((node) => console.log(`        ${node.target.join(' ')}`));
        }

        failures += blocking.length;
        await page.close();
    }

    await context.close();

    // Reduced motion: the hero video gets no sources and never plays.
    const calm = await browser.newContext({ reducedMotion: 'reduce' });
    const home = await open(calm, '/');
    await home.waitForTimeout(2500); // the video would start once the page is idle (about 1.2s)
    const video = await home.locator('video[data-hero-video]').evaluate((element) => ({
        paused: element.paused,
        sources: element.querySelectorAll('source').length,
        autoplay: element.autoplay,
    }));

    if (video.paused && video.sources === 0 && !video.autoplay) {
        console.log('✓ hero video stays still with prefers-reduced-motion');
    } else {
        console.log(`✗ hero video should stay still with prefers-reduced-motion: ${JSON.stringify(video)}`);
        failures++;
    }

    await calm.close();
} finally {
    await browser.close();
}

if (failures > 0) {
    console.error(`\n${failures} accessibility failure(s).`);
    process.exit(1);
}

console.log('\nNo serious or critical accessibility violations.');
