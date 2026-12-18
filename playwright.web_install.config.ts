/**
 * ---------------------------------------------------------------------
 *
 * GLPI - Gestionnaire Libre de Parc Informatique
 *
 * http://glpi-project.org
 *
 * @copyright 2015-2026 Teclib' and contributors.
 * @licence   https://www.gnu.org/licenses/gpl-3.0.html
 *
 * ---------------------------------------------------------------------
 *
 * LICENSE
 *
 * This file is part of GLPI.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 *
 * ---------------------------------------------------------------------
 */

import { defineConfig } from '@playwright/test';
import base_config, { DESKTOP_CHROME_USE } from './playwright.config';

/**
 * Playwright configuration file dedicated to the web installation test.
 *
 * The other tests run on an already installed GLPI instance, thus the
 * installation wizard can't be reached there. This test runs on a dedicated
 * PHP built-in server (see `tests/e2e/web_install/serve.php`) that uses its own
 * configuration and data directories, both emptied when the server starts.
 *
 * The test installs GLPI from scratch: it can't be retried without restarting
 * the server.
 */
const base_url = process.env.E2E_WEB_INSTALL_BASE_URL ?? 'http://localhost:8091';

export default defineConfig({
    // Inherit the common options (forbidOnly, trace, ...).
    ...base_config,

    testDir: './tests/e2e/web_install/specs',

    // A single test that changes the state of the server.
    workers: 1,
    fullyParallel: false,
    retries: 0,

    // The database initialization is long.
    timeout: 5 * 60 * 1000,

    use: {
        ...base_config.use,
        baseURL: base_url,

        // The test timeout is long, do not wait for it when an element is missing.
        actionTimeout: 30 * 1000,
        navigationTimeout: 30 * 1000,

        // The test can't be retried: keep the trace of a failed run.
        trace: 'retain-on-failure',
    },

    // Starts the server, unless it is already running (e.g. when the tests are
    // executed from another container than the GLPI one).
    // See: https://playwright.dev/docs/test-webserver
    webServer: {
        command: 'php tests/e2e/web_install/serve.php',
        url: `${base_url}/install/install.php`,
        reuseExistingServer: !process.env.CI,
        stdout: 'ignore',
        stderr: 'pipe',
    },

    // Folder for test artifacts.
    // It must be different from the folders used by the other configuration
    // files, as Playwright empties it when a run starts.
    outputDir: 'tests/e2e/output-web-install',

    // An HTML report written into a dedicated folder, so the reports of the other
    // runs are not destroyed.
    // A blob report cannot be used in the CI, as the blob reports merged by the CI
    // must all have been recorded with the same test directory.
    reporter: [
        ['html', {
            open: 'never',
            outputFolder: 'tests/e2e/results-web-install',
        }],
        ...(process.env.CI ? [['dot'] as const] : []),
    ],

    projects: [
        {
            name: 'web-install',
            use: DESKTOP_CHROME_USE,
        },
    ],
});
