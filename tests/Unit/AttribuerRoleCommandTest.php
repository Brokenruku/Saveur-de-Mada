<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Utilisateur;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

final class AttribuerRoleCommandTest extends TestCase
{
    private string $path;
    private ?SimplePdo $db;

    protected function setUp(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'saveur_roles_');
        self::assertIsString($path);
        $this->path = $path;
        $this->db = DatabaseFactory::create(new Config([
            'database' => ['driver' => 'sqlite', 'file_path' => $path],
        ]));
        $sql = file_get_contents(__DIR__ . '/../../migrations/20261207000000_epices.sql');
        self::assertIsString($sql);
        $this->db->exec($sql);
        (new Utilisateur($this->db))->creer('Marie', 'marie@example.test', password_hash('motdepasse123', PASSWORD_DEFAULT), 'user');
    }

    protected function tearDown(): void
    {
        $this->db = null;
        if (is_file($this->path)) {
            unlink($this->path);
        }
    }

    public function testCommandChangesOnlyExistingActiveAccounts(): void
    {
        self::assertSame(0, $this->executer('marie@example.test', 'manager'));
        self::assertSame('manager', $this->roleActuel());
        self::assertNotSame(0, $this->executer('marie@example.test', 'inconnu'));
        self::assertNotSame(0, $this->executer('inconnu@example.test', 'admin'));
        self::assertSame('manager', $this->roleActuel());

        self::assertSame(0, $this->executer('marie@example.test', 'admin'));
        self::assertNotSame(0, $this->executer('marie@example.test', 'manager'));
        self::assertSame('admin', $this->roleActuel());

        self::assertNotNull($this->db);
        $this->db->exec('UPDATE utilisateurs SET est_actif = 0');
        self::assertNotSame(0, $this->executer('marie@example.test', 'admin'));
        self::assertSame('admin', $this->roleActuel());
    }

    private function roleActuel(): string
    {
        self::assertNotNull($this->db);
        return (string) $this->db->runQuery(
            'SELECT roles.code FROM utilisateurs JOIN roles ON roles.id = utilisateurs.id_role'
        )->fetchColumn();
    }

    private function executer(string $email, string $role): int
    {
        $root = dirname(__DIR__, 2);
        $env = getenv();
        self::assertIsArray($env);
        $env['DB_DRIVER'] = 'sqlite';
        $env['DB_SQLITE_PATH'] = $this->path;
        $process = proc_open(
            [PHP_BINARY, $root . DIRECTORY_SEPARATOR . 'runway', 'role:attribuer', $email, $role],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            $root,
            $env
        );
        self::assertIsResource($process);
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        self::assertIsString($stdout);
        self::assertIsString($stderr);
        return proc_close($process);
    }
}
