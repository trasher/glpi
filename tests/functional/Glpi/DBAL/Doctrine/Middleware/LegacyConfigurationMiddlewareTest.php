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

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Connection as DriverConnection;
use Doctrine\Persistence\ConnectionRegistry;
use Glpi\DBAL\Doctrine\Middleware\LegacyConfigurationDriver;
use Glpi\Kernel\Kernel;
use Glpi\Tests\GLPITestCase;
use org\bovigo\vfs\vfsStream;
use RuntimeException;

class LegacyConfigurationMiddlewareTest extends GLPITestCase
{
    private function getConnection(string $name): Connection
    {
        /** @var Kernel $kernel */
        global $kernel;

        $registry = $kernel->getContainer()->get('doctrine');
        $this->assertInstanceOf(ConnectionRegistry::class, $registry);

        $connection = $registry->getConnection($name);
        $this->assertInstanceOf(Connection::class, $connection);

        return $connection;
    }

    public function testDefaultConnectionUsesLegacyConfiguration(): void
    {
        global $DB;

        $session = $this->getConnection('default')->fetchAssociative(
            'SELECT DATABASE() AS dbname, @@collation_connection AS collation'
        );

        $this->assertSame(['dbname' => $DB->dbdefault, 'collation' => 'utf8mb4_unicode_ci'], $session);
    }

    public function testUndefinedConfigurationClass(): void
    {
        // Does not depend on the presence of a `config_db_replica.php` file in the GLPI configuration directory.
        vfsStream::setup('config-dir', null, []);
        $driver = new LegacyConfigurationDriver(
            $this->createStub(Driver::class),
            vfsStream::url('config-dir/config_db_replica.php'),
            'GlpiTestUndefinedDBReplica'
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Database configuration class "GlpiTestUndefinedDBReplica" is not defined.');

        $driver->connect([]);
    }

    public function testConfigurationClassIsLoadedFromFile(): void
    {
        vfsStream::setup('config-dir', null, [
            'config_db_replica.php' => <<<PHP
                <?php
                class GlpiTestLegacyConfigurationDBReplica extends DBmysql
                {
                    public \$dbhost = 'replica.example.org:3307';
                    public \$dbuser = 'replica_user';
                    public \$dbpassword = 'replica%20password';
                    public \$dbdefault = 'glpi_replica';
                }
                PHP,
        ]);

        $wrapped_driver = $this->createMock(Driver::class);
        $wrapped_driver->expects($this->once())
            ->method('connect')
            ->with($this->callback(function (array $params): bool {
                $this->assertSame('replica.example.org', $params['host']);
                $this->assertSame(3307, $params['port']);
                $this->assertSame('replica_user', $params['user']);
                $this->assertSame('replica password', $params['password']);
                // `TEST_TOKEN` suffix may be added to the database name
                $this->assertStringStartsWith('glpi_replica', $params['dbname']);
                // Parameters defined in the container are kept
                $this->assertSame('mysqli', $params['driver']);
                return true;
            }))
            ->willReturn($this->createStub(DriverConnection::class));

        $driver = new LegacyConfigurationDriver(
            $wrapped_driver,
            vfsStream::url('config-dir/config_db_replica.php'),
            'GlpiTestLegacyConfigurationDBReplica'
        );
        $driver->connect(['driver' => 'mysqli']);
    }
}
