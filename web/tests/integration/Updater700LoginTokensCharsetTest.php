<?php
// SourceBans++ (c) 2014-2026 SourceBans++ Dev Team
// Licensed under the Elastic License 2.0.
// See LICENSE.txt for the full license text and THIRD-PARTY-NOTICES.txt for attributions.

declare(strict_types=1);

namespace Sbpp\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Sbpp\Db\Database;

final class Updater700LoginTokensCharsetTest extends TestCase
{
    public function testCreatesLoginTokensWithConfiguredCharsetAndCanRunTwice(): void
    {
        // Use a separate prefix so even a failed CREATE leaves the fixture intact.
        $prefix = 'migration_' . bin2hex(random_bytes(6));
        $db = new Database(DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS, $prefix, DB_CHARSET);
        $migration = new class($db) {
            public function __construct(public Database $dbs) {}

            public function run(): bool
            {
                return require ROOT . 'updater/data/700.php';
            }
        };

        $db->query('CREATE TEMPORARY TABLE `:prefix_settings` (`setting` varchar(128) PRIMARY KEY, `value` text)')->execute();
        try {
            self::assertTrue($migration->run());
            self::assertTrue($migration->run());
            $row = $db->query('SELECT TABLE_COLLATION FROM information_schema.TABLES
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table')->single(['table' => $prefix . '_login_tokens']);
            self::assertStringStartsWith(DB_CHARSET . '_', $row['TABLE_COLLATION']);
        } finally {
            $db->query('DROP TABLE IF EXISTS `:prefix_login_tokens`')->execute();
        }
    }
}
