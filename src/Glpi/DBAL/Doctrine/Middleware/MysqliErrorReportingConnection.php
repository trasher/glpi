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

use Doctrine\DBAL\Driver\Middleware\AbstractConnectionMiddleware;
use Doctrine\DBAL\Driver\Result;
use Doctrine\DBAL\Driver\Statement;

final class MysqliErrorReportingConnection extends AbstractConnectionMiddleware
{
    public function prepare(string $sql): Statement
    {
        return new MysqliErrorReportingStatement(
            MysqliErrorReporting::strict(fn() => parent::prepare($sql))
        );
    }

    public function query(string $sql): Result
    {
        return MysqliErrorReporting::strict(fn() => parent::query($sql));
    }

    public function exec(string $sql): int|string
    {
        return MysqliErrorReporting::strict(fn() => parent::exec($sql));
    }

    public function lastInsertId(): int|string
    {
        return MysqliErrorReporting::strict(fn() => parent::lastInsertId());
    }

    public function beginTransaction(): void
    {
        MysqliErrorReporting::strict(fn() => parent::beginTransaction());
    }

    public function commit(): void
    {
        MysqliErrorReporting::strict(fn() => parent::commit());
    }

    public function rollBack(): void
    {
        MysqliErrorReporting::strict(fn() => parent::rollBack());
    }

    public function getServerVersion(): string
    {
        return MysqliErrorReporting::strict(fn() => parent::getServerVersion());
    }
}
