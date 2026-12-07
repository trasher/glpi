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

use mysqli_driver;

/**
 * @internal
 */
final class MysqliErrorReporting
{
    /**
     * Error reporting mode expected by Doctrine DBAL.
     */
    private const STRICT_MODE = MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT;

    /**
     * Execute the given callback with the strict `mysqli` error reporting mode, then restore the previous mode.
     *
     * @template T
     *
     * @param callable(): T $callback
     *
     * @return T
     */
    public static function strict(callable $callback): mixed
    {
        $previous_mode = (new mysqli_driver())->report_mode;
        if (($previous_mode & self::STRICT_MODE) === self::STRICT_MODE) {
            return $callback();
        }

        mysqli_report(self::STRICT_MODE);
        try {
            return $callback();
        } finally {
            mysqli_report($previous_mode);
        }
    }
}
