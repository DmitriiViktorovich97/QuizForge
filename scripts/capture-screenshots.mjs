import { chromium } from 'playwright';
import fs from 'node:fs';

const baseURL = process.env.APP_URL ?? 'http://127.0.0.1:8000';
const output = 'artifacts/screenshots';

fs.mkdirSync(output, { recursive: true });

const browser = await chromium.launch({ headless: true });
const page = await browser.newPage({ viewport: { width: 1440, height: 1100 }, deviceScaleFactor: 1 });

try {
    await page.goto(baseURL, { waitUntil: 'networkidle' });
    await page.screenshot({ path: `${output}/01-dashboard.png`, fullPage: true });

    const startForm = page.locator('form').filter({ has: page.locator('input[name="topic"]') }).first();
    await startForm.locator('button').click();
    await page.waitForFunction(() => window.location.pathname.startsWith('/quizzes/'));
    await page.waitForLoadState('networkidle');
    await page.screenshot({ path: `${output}/02-question.png`, fullPage: true });

    for (let index = 0; index < 3; index++) {
        const answerForm = page.locator('form[action*="/answer"]');
        await answerForm.locator('input[name="option"]').first().check();
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            answerForm.locator('button').click(),
        ]);
    }

    await page.screenshot({ path: `${output}/03-result.png`, fullPage: true });
    console.log(`Screenshots saved to ${output}`);
} finally {
    await browser.close();
}
