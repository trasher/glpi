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

import { test, expect } from '@playwright/test';
import { GlpiPage } from '../../pages/GlpiPage';
import { LoginPage } from '../../pages/LoginPage';

// These values must match the ones used by `tests/e2e/web_install/serve.php`.
const db_host     = process.env.E2E_WEB_INSTALL_DB_HOST ?? 'db';
const db_user     = process.env.E2E_WEB_INSTALL_DB_USER ?? 'root';
const db_password = process.env.E2E_WEB_INSTALL_DB_PASSWORD ?? '';
const db_name     = process.env.E2E_WEB_INSTALL_DB_NAME ?? 'glpi_e2e_web_install';

test('Install GLPI using the web installation wizard', async ({ page }) => {
    const glpi_page = new GlpiPage(page);
    const continue_button = page.getByRole('button', { name: 'Continue' });

    await test.step('Choose the language', async () => {
        await page.goto('/install/install.php');
        await expect(page.getByRole('heading', { name: 'Select your language' })).toBeVisible();
        await glpi_page.doSetDropdownValue(page.getByRole('combobox'), 'English');
        await page.getByRole('button', { name: 'OK' }).click();
    });

    await test.step('Accept the license', async () => {
        await expect(page.getByRole('textbox')).toContainText('GNU GENERAL PUBLIC LICENSE');
        await continue_button.click();
    });

    await test.step('Choose to install GLPI', async () => {
        await expect(page.getByRole('heading', { name: 'Beginning of the installation' })).toBeVisible();
        await page.getByRole('button', { name: 'Install' }).click();
    });

    await test.step('Check the requirements', async () => {
        await expect(page.getByRole('heading', {
            name: 'Checking of the compatibility of your environment with the execution of GLPI',
        })).toBeVisible();
        // The "Continue" button is not displayed when a mandatory requirement is missing.
        await continue_button.click();
    });

    await test.step('Set the database connection', async () => {
        await expect(page.getByRole('heading', { name: 'Database connection setup' })).toBeVisible();
        await page.getByLabel('SQL server (MariaDB or MySQL)').fill(db_host);
        await page.getByLabel('SQL user').fill(db_user);
        await page.getByLabel('SQL password').fill(db_password);
        await continue_button.click();
    });

    await test.step('Create a new database', async () => {
        await expect(page.getByText('Database connection successful')).toBeVisible();
        await expect(page.getByRole('radio', { name: db_name, exact: true })).toHaveCount(0);
        // The input has no label, it is identified by the text displayed above it.
        // eslint-disable-next-line playwright/no-raw-locators
        await page.locator('input[name="newdatabasename"]').fill(db_name);
        await continue_button.click();
    });

    await test.step('Initialize the database', async () => {
        await expect(page.getByRole('heading', { name: 'Initialization of the database' })).toBeVisible();
        // Once the operation is over, either the "Continue" button (success)
        // or the "Back" button (failure) is displayed.
        const back_button = page.getByRole('button', { name: 'Back' });
        await expect(continue_button.or(back_button)).toBeVisible({ timeout: 4 * 60 * 1000 });
        await expect(back_button, 'The database initialization failed').toBeHidden();
        await expect(page.getByRole('progressbar')).toHaveAttribute('aria-valuenow', '100');
        await expect(continue_button).toBeEnabled();
        await continue_button.click();
    });

    await test.step('Skip the telemetry and the GLPI Network steps', async () => {
        await expect(page.getByRole('heading', { name: 'Collect data' })).toBeVisible();
        await continue_button.click();
        await expect(page.getByRole('heading', { name: 'One last thing before starting' })).toBeVisible();
        await continue_button.click();
    });

    await test.step('Finish the installation', async () => {
        await expect(page.getByRole('heading', { name: 'The installation is finished' })).toBeVisible();
        await expect(page.getByText('glpi/glpi for the administrator account')).toBeVisible();
        await page.getByRole('link', { name: 'Use GLPI' }).click();
    });

    await test.step('Log in with the default administrator account', async () => {
        await expect(page).toHaveTitle('Authentication - GLPI');
        await new LoginPage(page).doLogin('glpi', 'glpi');
        await expect(page).toHaveTitle('Standard interface - GLPI');
    });

    await test.step('The installation wizard is no longer accessible', async () => {
        // Once the configuration file exists, the wizard redirects to the index.
        // It resets the session before doing so, thus the login page is displayed.
        await page.goto('/install/install.php');
        await expect(page).not.toHaveURL(/\/install\//);
        await expect(page).toHaveTitle('Authentication - GLPI');
    });
});
