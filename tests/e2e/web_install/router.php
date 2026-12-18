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
 * Router of the PHP built-in server used by the web installation e2e test.
 *
 * It reproduces the recommended web server configuration: the document root is
 * the `public` directory, existing files are served as is and any other request
 * is forwarded to the `public/index.php` front controller.
 *
 * Unlike `tests/router.php`, it does not force any environment: the
 * environment and the configuration/data directories are given by the
 * environment variables set in `serve.php`.
 */

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (is_string($path) && $path !== '/' && is_file(dirname(__DIR__, 3) . '/public' . $path)) {
    return false;
}

$_SERVER['SCRIPT_NAME'] = '/index.php';
require(dirname(__DIR__, 3) . '/public/index.php');
