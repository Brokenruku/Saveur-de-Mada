<?php

declare(strict_types=1);

namespace App\Service;

use App\Utils\Config;
use RuntimeException;

class EnvoiEmailVerification
{
    private Config $config;

    public function __construct(Config $config)
    {
        $this->config = $config;
    }

    public function envoyer(string $destinataire, string $url): bool
    {
        if ($this->config->env() === 'development') {
            return $this->simuler($destinataire, $url);
        }

        $expediteur = (string) $this->config->get('mail.from', '');
        if (filter_var($expediteur, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('Configurez MAIL_FROM avec une adresse e-mail valide.');
        }

        $objet = '=?UTF-8?B?' . base64_encode('Vérifiez votre adresse e-mail') . '?=';
        $corps = "Bonjour,\n\nConfirmez votre adresse e-mail en ouvrant ce lien :\n"
            . $url . "\n\nCe lien expire dans 24 heures.\n";
        $entetes = 'From: Saveur de Mada <' . $expediteur . ">\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: 8bit";
        if (!mail($destinataire, $objet, $corps, $entetes)) {
            error_log('Échec de l’envoi d’un e-mail de vérification.');
            return false;
        }

        return true;
    }

    private function simuler(string $destinataire, string $url): bool
    {
        $dossier = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR
            . 'cache' . DIRECTORY_SEPARATOR . 'verification-email';
        if (is_link($dossier) || (!is_dir($dossier) && !mkdir($dossier, 0700, true))) {
            throw new RuntimeException('Impossible de créer le dossier de vérification simulée.');
        }
        if (DIRECTORY_SEPARATOR !== '\\' && !chmod($dossier, 0700)) {
            throw new RuntimeException('Impossible de protéger le dossier de vérification simulée.');
        }

        $chemin = $dossier . DIRECTORY_SEPARATOR . bin2hex(random_bytes(16)) . '.txt';
        $contenu = "Destinataire : " . $destinataire . "\nLien : " . $url . "\n";
        $handle = fopen($chemin, 'x');
        if ($handle === false) {
            throw new RuntimeException('Impossible de créer le fichier de vérification simulée.');
        }
        try {
            if (DIRECTORY_SEPARATOR !== '\\' && !chmod($chemin, 0600)) {
                throw new RuntimeException('Impossible de protéger le fichier de vérification simulée.');
            }
            if (fwrite($handle, $contenu) !== strlen($contenu) || !fflush($handle)) {
                throw new RuntimeException('Impossible d’enregistrer le lien de vérification simulée.');
            }
        } finally {
            fclose($handle);
        }

        return true;
    }
}
