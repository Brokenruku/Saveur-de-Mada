<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\ReinitialisationMotDePasse;
use App\Utils\Config;
use RuntimeException;

final class Reinitialisation
{
    private ReinitialisationMotDePasse $demandes;
    private Config $config;

    public function __construct(ReinitialisationMotDePasse $demandes, Config $config)
    {
        $this->demandes = $demandes;
        $this->config = $config;
    }

    public function disponible(): bool
    {
        return $this->config->env() === 'development';
    }

    public function demander(string $email, string $ip): void
    {
        if (!$this->disponible()) {
            throw new RuntimeException('La réinitialisation simulée est réservée au développement.');
        }
        $jeton = bin2hex(random_bytes(32));
        if (!$this->demandes->creerDemande($email, $ip, hash('sha256', $jeton))) {
            return;
        }
        $dossier = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR
            . 'cache' . DIRECTORY_SEPARATOR . 'reinitialisation';
        if (is_link($dossier) || (!is_dir($dossier) && !mkdir($dossier, 0700, true))) {
            throw new RuntimeException('Impossible de créer le dossier de réinitialisation simulée.');
        }
        if (DIRECTORY_SEPARATOR !== '\\' && !chmod($dossier, 0700)) {
            throw new RuntimeException('Impossible de protéger le dossier de réinitialisation simulée.');
        }
        $chemin = $dossier . DIRECTORY_SEPARATOR . bin2hex(random_bytes(16)) . '.txt';
        $contenu = "Destinataire : " . $email . "\nLien : " . $this->config->baseUrl()
            . 'reinitialiser-mot-de-passe?jeton=' . $jeton . "\n";
        $handle = fopen($chemin, 'x');
        if ($handle === false) {
            throw new RuntimeException('Impossible de créer le fichier de réinitialisation simulée.');
        }
        try {
            if (DIRECTORY_SEPARATOR !== '\\' && !chmod($chemin, 0600)) {
                throw new RuntimeException('Impossible de protéger le fichier de réinitialisation simulée.');
            }
            if (fwrite($handle, $contenu) !== strlen($contenu)) {
                throw new RuntimeException('Impossible d’écrire le lien de réinitialisation simulée.');
            }
            if (!fflush($handle)) {
                throw new RuntimeException('Impossible d’enregistrer le lien de réinitialisation simulée.');
            }
        } finally {
            fclose($handle);
        }
    }

    public function jetonValide(string $jeton): bool
    {
        return preg_match('/\A[a-f0-9]{64}\z/', $jeton) === 1
            && $this->demandes->jetonValide(hash('sha256', $jeton));
    }

    public function reinitialiser(string $jeton, string $motDePasse): bool
    {
        return preg_match('/\A[a-f0-9]{64}\z/', $jeton) === 1
            && strlen($motDePasse) >= 8 && strlen($motDePasse) <= 72
            && $this->demandes->reinitialiser(hash('sha256', $jeton), password_hash($motDePasse, PASSWORD_DEFAULT));
    }
}
