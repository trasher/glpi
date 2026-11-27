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

namespace Glpi\DBAL\Doctrine\Middleware;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsMiddleware;
use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Middleware;

/**
 * Ensures that `mysqli` reports errors with exceptions while Doctrine DBAL uses it.
 *
 * The `mysqli` driver of Doctrine DBAL relies on `mysqli_sql_exception` to detect errors and does
 * not check most return values. The `mysqli` error reporting mode is global to the PHP process,
 * and some GLPI code disables it (`mysqli_report(MYSQLI_REPORT_OFF)`) to check return values of
 * its own `mysqli` calls (e.g. the installation processes). Without this middleware, a failing
 * query executed by Doctrine DBAL in such context would be silently ignored.
 *
 * The strict mode is enabled only during each driver call, and the previous mode is restored
 * afterwards, so that the code that relies on the previous mode is not affected.
 *
 * It must be the innermost middleware, so that calls made by other middlewares are covered too.
 */
#[AsMiddleware(priority: 1024)]
final class MysqliErrorReportingMiddleware implements Middleware
{
    public function wrap(Driver $driver): Driver
    {
        return new MysqliErrorReportingDriver($driver);
    }
}
