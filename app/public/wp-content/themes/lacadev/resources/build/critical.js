/* eslint-disable no-console */
/**
 * Critical CSS Generator
 * Run via: npm run critical
 */
const fs = require('fs');
const path = require('path');
const puppeteer = require('puppeteer');
const config = require('../../config.json');

// Allow skipping critical CSS generation in environments where Chrome can't launch
// Usage: SKIP_CRITICAL=1 yarn build
if (process.env.SKIP_CRITICAL === '1') {
    console.log('ℹ️  SKIP_CRITICAL=1, skipping Critical CSS generation.');
    process.exit(0);
}

// Watchdog so a hung browser never stalls yarn build indefinitely
const watchdog = setTimeout(() => {
    console.error('❌ Critical CSS generation timed out after 120s.');
    process.exit(1);
}, 120000);
watchdog.unref();

// Get dev URL from config or fallback
const targetUrl = (config.development && config.development.url) ? config.development.url : 'http://lacadev.local';

console.log(`Starting Critical CSS generation from: ${targetUrl}`);

// Resolve paths
// theme/dist is where we want to save
const distPath = path.resolve(__dirname, '../../dist/');

// Dimensions to check
const dimensions = [
    {
        height: 640,
        width: 360, // Mobile
    },
    {
        height: 1024,
        width: 768, // Tablet
    },
    {
        height: 900,
        width: 1200, // Desktop
    },
];

(async () => {
    const systemChrome = '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';
    const launchOpts = {
        headless: true,
        args: ['--no-sandbox', '--disable-setuid-sandbox', '--ignore-certificate-errors'],
    };
    if (fs.existsSync(systemChrome)) {
        launchOpts.executablePath = systemChrome;
    }

    let browser = null;
    let browserPromise = null;

    const getBrowser = () => {
        if (browser && browser.isConnected()) {
            return Promise.resolve(browser);
        }
        if (!browserPromise) {
            browserPromise = puppeteer.launch(launchOpts).then((instance) => {
                browser = instance;
                browserPromise = null;
                return instance;
            }).catch((err) => {
                browserPromise = null;
                throw err;
            });
        }
        return browserPromise;
    };

    try {
        const { generate } = await import('critical');

        await generate({
            base: distPath,
            src: targetUrl,
            target: 'styles/critical.css',
            inline: false,
            extract: false,
            dimensions: dimensions,
            // Ignore strict font loading in critical path to avoid FOUT issues
            ignore: {
                atrule: ['@font-face'],
            },
            penthouse: {
                puppeteer: {
                    getBrowser,
                },
                timeout: 60000,
                unstableKeepBrowserAlive: true,
            },
        });

        console.log('✅ Critical CSS generated successfully at: dist/styles/critical.css');
        clearTimeout(watchdog);
        if (browser) {
            await browser.close().catch(() => {});
            browser = null;
        }
        process.exit(0);
    } catch (err) {
        console.error('❌ Critical CSS Generation Failed:', err);
        clearTimeout(watchdog);
        if (browser) {
            await browser.close().catch(() => {});
            browser = null;
        }
        // Default to non-fatal so `yarn build` can succeed even if Puppeteer crashes.
        // Set CRITICAL_STRICT=1 to fail the build on error.
        if (process.env.CRITICAL_STRICT === '1') {
            process.exit(1);
        }
        console.log('ℹ️  Continuing build (set CRITICAL_STRICT=1 to fail on critical errors).');
        process.exit(0);
    } finally {
        clearTimeout(watchdog);
        if (browser) {
            await browser.close().catch(() => {});
            browser = null;
        }
    }
})();
