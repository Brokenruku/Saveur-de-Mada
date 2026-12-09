<?php

declare(strict_types=1);

namespace App\Command;

use App\Model\Utilisateur;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use App\Utils\Env;
use flight\commands\AbstractBaseCommand;
use InvalidArgumentException;
use PDOException;
use RuntimeException;

final class AttribuerRoleCommand extends AbstractBaseCommand
{
    /** @param array<string,mixed> $config */
    public function __construct(array $config)
    {
        parent::__construct('role:attribuer', 'Attribuer un rôle à un compte actif existant', $config);
        $this->argument('<email>', 'Adresse e-mail du compte');
        $this->argument('<role>', 'Rôle : user, manager ou admin');
    }

    public function execute(string $email, string $role): int
    {
        $io = $this->io();
        $email = strtolower(trim($email));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || !in_array($role, Utilisateur::ROLES_COMPTE, true)) {
            $io->error('Indiquez un e-mail valide et un rôle parmi user, manager et admin.', true);
            return 1;
        }

        $root = dirname(__DIR__, 2);
        $configFile = $root . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'config'
            . DIRECTORY_SEPARATOR . 'config.php';
        if (!is_file($configFile)) {
            $io->error('Configuration absente : créez app/config/config.php.', true);
            return 1;
        }
        Env::load($root . DIRECTORY_SEPARATOR . '.env');
        $config = require $configFile;
        if (!is_array($config)) {
            $io->error('La configuration doit être un tableau.', true);
            return 1;
        }

        try {
            $db = DatabaseFactory::create(new Config(Config::mergeEnv($config, $_ENV)));
            $modifie = (new Utilisateur($db))->attribuerRole($email, $role);
        } catch (PDOException | RuntimeException | InvalidArgumentException $e) {
            $io->error('Attribution impossible : ' . $e->getMessage(), true);
            return 1;
        }

        if (!$modifie) {
            $io->error('Attribution impossible : compte actif introuvable ou dernier administrateur protégé.', true);
            return 1;
        }
        $io->ok('Rôle attribué au compte demandé.', true);
        return 0;
    }
}
