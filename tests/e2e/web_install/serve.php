<?php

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

/**
 * Starts the PHP built-in server used by the web installation e2e test
 * (see `playwright.web_install.config.ts`).
 *
 * Each call starts from scratch: the test database is dropped and the
 * configuration and data directories are emptied, so the installation wizard
 * is displayed as on a brand new GLPI instance.
 *
 * Supported environment variables:
 * - E2E_WEB_INSTALL_DB_HOST     (default: `db`),
 * - E2E_WEB_INSTALL_DB_USER     (default: `root`),
 * - E2E_WEB_INSTALL_DB_PASSWORD (default: empty),
 * - E2E_WEB_INSTALL_DB_NAME     (default: `glpi_e2e_web_install`),
 * - E2E_WEB_INSTALL_PORT        (default: `8091`).
 *
 * The database variables must have the same values as the ones given to the
 * test itself.
 */

$env = static function (string $name, string $default): string {
    $value = getenv($name);
    return $value !== false && $value !== '' ? $value : $default;
};

$db_host     = $env('E2E_WEB_INSTALL_DB_HOST', 'db');
$db_user     = $env('E2E_WEB_INSTALL_DB_USER', 'root');
$db_password = $env('E2E_WEB_INSTALL_DB_PASSWORD', '');
$db_name     = $env('E2E_WEB_INSTALL_DB_NAME', 'glpi_e2e_web_install');
$port        = $env('E2E_WEB_INSTALL_PORT', '8091');

$root_dir    = dirname(__DIR__, 3);
$config_dir  = __DIR__ . '/glpi_config';
$var_dir     = __DIR__ . '/glpi_files';

// Drop the database created by a previous run.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
[$host, $db_port] = array_pad(explode(':', $db_host, 2), 2, null);
$link = new mysqli($host, $db_user, $db_password, '', $db_port !== null ? (int) $db_port : null);
$link->query(sprintf('DROP DATABASE IF EXISTS `%s`', str_replace("`", "``", $db_name)));
$link->close();

// Empty the configuration and data directories.
foreach ([$config_dir, $var_dir] as $dir) {
    if (is_dir($dir)) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $file) {
            /** @var SplFileInfo $file */
            if ($file->isDir() && !$file->isLink()) {
                rmdir($file->getPathname());
            } else {
                unlink($file->getPathname());
            }
        }
    } else {
        mkdir($dir, 0o755, true);
    }
}

// Start the server.
// The configuration and data directories override the ones of the
// `e2e_testing` environment, used by the other e2e tests.
putenv('GLPI_ENVIRONMENT_TYPE=e2e_testing');
putenv('GLPI_CONFIG_DIR=' . $config_dir);
putenv('GLPI_VAR_DIR=' . $var_dir);

// Several workers are required: during the database initialization, the
// browser polls the progress of the operation while the request that runs it
// is still being processed.
putenv('PHP_CLI_SERVER_WORKERS=4');

// The shell writes its PID, which becomes the server PID thanks to `exec`.
// It is used to stop the server when it is not started by Playwright.
passthru(
    sprintf(
        'echo $$ > %s && exec %s -S %s -t %s %s',
        escapeshellarg($var_dir . '/server.pid'),
        escapeshellarg(PHP_BINARY),
        escapeshellarg('0.0.0.0:' . $port),
        escapeshellarg($root_dir . '/public'),
        escapeshellarg(__DIR__ . '/router.php'),
    ),
    $exit_code
);
exit($exit_code);
