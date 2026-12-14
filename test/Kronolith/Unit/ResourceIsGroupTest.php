<?php

/**
 * Copyright 2026 The Horde Project (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (GPL). If you
 * did not receive this file, see http://www.horde.org/licenses/gpl.
 *
 * @category   Horde
 * @copyright  2026 The Horde Project
 * @license    http://www.horde.org/licenses/gpl GPL
 * @package    Kronolith
 * @subpackage UnitTests
 */

// TODO: This should not be necessary with better Autoloader setup.
require_once dirname(__DIR__, 3) . '/migration/24_kronolith_upgrade_resourcestoshares.php';

/**
 * The isgroup share attribute is stored in an integer column. Horde_Db
 * quotes PHP booleans as 't'/'f' for PostgreSQL, which rejects them for
 * integer columns (horde/kronolith#91), so the attribute must be set as an
 * integer.
 *
 * The test suite has no PostgreSQL database, so these tests check the PHP
 * type that reaches the share object, not the database round trip. The
 * PostgreSQL failure and the fix were reproduced separately against
 * PostgreSQL 17 with the Sqlng share driver.
 *
 * @coversNothing
 */
class Kronolith_Unit_ResourceIsGroupTest extends PHPUnit\Framework\TestCase
{
    private array $saved = [];
    private object $shares;

    protected function setUp(): void
    {
        foreach (['conf', 'injector', 'registry'] as $global) {
            $this->saved[$global] = $GLOBALS[$global] ?? null;
        }

        $this->shares = new class {
            public array $created = [];

            public function newShare($owner, $name, $display)
            {
                $share = new class {
                    public array $attributes = [];
                    public function set($attribute, $value)
                    {
                        $this->attributes[$attribute] = $value;
                    }
                    public function get($attribute)
                    {
                        return $this->attributes[$attribute] ?? null;
                    }
                    public function getId()
                    {
                        return null;
                    }
                    public function addDefaultPermission($permission) {}
                    public function save() {}
                };
                $this->created[] = $share;
                return $share;
            }
        };

        $shareFactory = new class ($this->shares) {
            public function __construct(private object $shares) {}
            public function create($app)
            {
                return $this->shares;
            }
        };
        $driverFactory = new class {
            public function create($driver)
            {
                return new class {
                    public function save($resource)
                    {
                        return $resource;
                    }
                };
            }
        };
        $GLOBALS['injector'] = new class ($this->shares, $shareFactory, $driverFactory) {
            public function __construct(
                private object $shares,
                private object $shareFactory,
                private object $driverFactory
            ) {}
            public function getInstance($name)
            {
                return match ($name) {
                    'Kronolith_Shares' => $this->shares,
                    'Horde_Core_Factory_Share' => $this->shareFactory,
                    'Kronolith_Factory_Driver' => $this->driverFactory,
                };
            }
        };
        $GLOBALS['registry'] = new class {
            public function getAuth()
            {
                return 'admin';
            }
        };
        $GLOBALS['conf'] = ['umask' => 0o77, 'sql' => [], 'resource' => ['params' => []]];
    }

    protected function tearDown(): void
    {
        foreach ($this->saved as $global => $value) {
            $GLOBALS[$global] = $value;
        }
    }

    public function testMigrationPassesIsGroupToShareAsInteger(): void
    {
        $db = new Horde_Db_Adapter_Pdo_Sqlite(['dbname' => ':memory:']);
        foreach (['kronolith_sharesng', 'kronolith_shares'] as $table) {
            $t = $db->createTable($table, ['autoincrementKey' => 'share_id']);
            $t->column('share_name', 'string', ['limit' => 255]);
            $t->end();
        }
        $t = $db->createTable('kronolith_resources', ['autoincrementKey' => 'resource_id']);
        $t->column('resource_name', 'string', ['limit' => 255]);
        $t->column('resource_calendar', 'string', ['limit' => 255]);
        $t->column('resource_description', 'binary');
        $t->column('resource_response_type', 'integer');
        $t->column('resource_type', 'string', ['limit' => 255]);
        $t->column('resource_members', 'binary');
        $t->column('resource_email', 'string', ['limit' => 255]);
        $t->end();
        foreach (['Single', 'Group'] as $type) {
            $db->insert(
                'INSERT INTO kronolith_resources (resource_name, resource_calendar, resource_description, resource_response_type, resource_type, resource_members, resource_email) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$type, strtolower($type), new Horde_Db_Value_Binary(''), 1, $type, new Horde_Db_Value_Binary(''), '']
            );
        }

        $migration = new KronolithUpgradeResourcesToShares($db);
        $migration->up();

        $this->assertCount(2, $this->shares->created);
        $this->assertSame(0, $this->shares->created[0]->attributes['isgroup']);
        $this->assertSame(1, $this->shares->created[1]->attributes['isgroup']);
    }

    public function testAddResourceGroupPassesIsGroupToShareAsInteger(): void
    {
        Kronolith_Resource::addResource([
            'name' => 'Beamers',
            'desc' => '',
            'group' => true,
            'members' => [],
        ]);

        $this->assertCount(1, $this->shares->created);
        $this->assertSame(1, $this->shares->created[0]->attributes['isgroup']);
    }
}
