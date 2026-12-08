<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\Config;
use App\Utils\DatabaseFactory;
use PHPUnit\Framework\TestCase;

final class DatabaseFactoryTest extends TestCase
{
    public function testRelativeSqlitePathUsesProjectRootRegardlessOfWorkingDirectory(): void
    {
        $root = dirname(__DIR__, 2);
        $path = tempnam($root, 'test-db-');
        self::assertIsString($path);
        $cwd = getcwd();
        self::assertIsString($cwd);
        $shadow = $root . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . basename($path);
        self::assertFileDoesNotExist($shadow);
        $db = null;
        try {
            self::assertTrue(chdir($root . DIRECTORY_SEPARATOR . 'public'));
            $db = DatabaseFactory::create(new Config([
                'database' => ['driver' => 'sqlite', 'file_path' => basename($path)],
            ]));
            $row = $db->runQuery('PRAGMA database_list')->fetch();
            self::assertIsArray($row);
            self::assertSame(realpath($path), realpath((string) $row['file']));
            self::assertFileDoesNotExist($shadow);
        } finally {
            $db = null;
            chdir($cwd);
            if (is_file($path)) {
                unlink($path);
            }
            if (is_file($shadow)) {
                unlink($shadow);
            }
        }
    }
}
