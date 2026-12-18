import { defineConfig } from '@playwright/test';

export default defineConfig({
    testDir: './tests/e2e',
    outputDir: '/tmp/meetfit-playwright',
    reporter: 'list',
    workers: 1,
    retries: 0,
    use: {
        baseURL: 'http://localhost:8000',
        browserName: 'chromium',
    },
});
