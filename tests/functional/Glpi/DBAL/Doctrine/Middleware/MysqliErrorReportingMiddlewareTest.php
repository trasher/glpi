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

namespace tests\units\Glpi\DBAL\Doctrine\Middleware;

use DB;
use Doctrine\DBAL\Exception as DBALException;
use Glpi\DBAL\Doctrine\ConnectionFactory;
use Glpi\DBAL\Doctrine\ConnectionParamsFactory;
use Glpi\Tests\GLPITestCase;
use mysqli;
use mysqli_driver;

class MysqliErrorReportingMiddlewareTest extends GLPITestCase
{
    private int $report_mode;

    public function setUp(): void
    {
        parent::setUp();
        $this->report_mode = (new mysqli_driver())->report_mode;
        mysqli_report(MYSQLI_REPORT_OFF);
    }

    public function tearDown(): void
    {
        mysqli_report($this->report_mode);
        parent::tearDown();
    }

    public function testErrorsAreReportedWhenReportingIsDisabled(): void
    {
        $connection = ConnectionFactory::create(ConnectionParamsFactory::fromConfigClass(DB::class));

        $statement = $connection->prepare('INSERT INTO glpi_configs (id, context, name) VALUES (?, ?, ?)');
        $statement->bindValue(1, 1);
        $statement->bindValue(2, 'core');
        $statement->bindValue(3, 'version');

        try {
            $statement->executeStatement();
            $this->fail('A duplicate key error is expected.');
        } catch (DBALException $e) {
            $this->assertStringContainsString('Duplicate entry', $e->getMessage());
        }

        $connection->close();
    }

    public function testPreviousReportingModeIsRestored(): void
    {
        $connection = ConnectionFactory::create(ConnectionParamsFactory::fromConfigClass(DB::class));
        $this->assertSame(1, (int) $connection->fetchOne('SELECT 1'));
        $connection->close();

        $this->assertSame(MYSQLI_REPORT_OFF, (new mysqli_driver())->report_mode);
    }

    public function testErrorsAreReportedOnNativeConnection(): void
    {
        global $DB;

        // Simulates the installation process, which opens its own `mysqli` connection with reporting disabled.
        $params = ConnectionParamsFactory::fromConfigClass(DB::class);
        $mysqli = new mysqli(
            $params['host'],
            $params['user'],
            $params['password'],
            $params['dbname'],
            $params['port'] ?? 0,
            $params['unix_socket'] ?? null
        );
        $connection = ConnectionFactory::createFromNativeConnection($mysqli);

        try {
            $connection->executeQuery('SELECT * FROM glpi_this_table_does_not_exist');
            $this->fail('An unknown table error is expected.');
        } catch (DBALException $e) {
            $this->assertStringContainsString("doesn't exist", $e->getMessage());
        }

        // Native calls made by the installation process still rely on return values.
        $this->assertFalse($mysqli->query('SELECT * FROM glpi_this_table_does_not_exist'));

        $connection->close();
    }
}
