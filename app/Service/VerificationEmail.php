<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\JetonUtilisateur;
use App\Model\Utilisateur;
use App\Utils\Config;

class VerificationEmail
{
    private Utilisateur $utilisateurs;
    private JetonUtilisateur $jetons;
    private EnvoiEmailVerification $envoi;
    private Config $config;

    public function __construct(
        Utilisateur $utilisateurs,
        JetonUtilisateur $jetons,
        EnvoiEmailVerification $envoi,
        Config $config
    ) {
        $this->utilisateurs = $utilisateurs;
        $this->jetons = $jetons;
        $this->envoi = $envoi;
        $this->config = $config;
    }

    public function demanderVerification(string $email, string $ip): bool
    {
        $utilisateur = $this->utilisateurs->trouverEnAttenteEmail($email);
        if ($utilisateur === null) {
            return false;
        }

        return $this->preparerEtEnvoyer(
            $utilisateur['id'],
            $email,
            'email_verification',
            $ip
        );
    }

    public function demanderChangement(int $id, string $email, string $ip): bool
    {
        $utilisateur = $this->utilisateurs->trouverActifParId($id);
        if ($utilisateur === null || strcasecmp($email, $utilisateur['email']) === 0) {
            return false;
        }

        return $this->preparerEtEnvoyer(
            $id,
            $email,
            'email_change',
            $ip
        );
    }

    public function jetonValide(string $jeton): bool
    {
        return preg_match('/\A[a-f0-9]{64}\z/', $jeton) === 1
            && $this->jetons->jetonValide(hash('sha256', $jeton));
    }

    public function confirmer(string $jeton): bool
    {
        return preg_match('/\A[a-f0-9]{64}\z/', $jeton) === 1
            && $this->jetons->confirmer(hash('sha256', $jeton));
    }

    private function preparerEtEnvoyer(
        int $id,
        string $email,
        string $objectif,
        string $ip
    ): bool {
        $jeton = bin2hex(random_bytes(32));
        $hash = hash('sha256', $jeton);
        $cree = $objectif === 'email_verification'
            ? $this->jetons->creerVerificationEmail($id, $email, $ip, $hash)
            : $this->jetons->creerChangementEmail($id, $email, $ip, $hash);
        if (!$cree) {
            return false;
        }

        $url = $this->config->publicBaseUrl() . 'email-verification/confirmer?jeton=' . $jeton;
        return $this->envoi->envoyer($email, $url);
    }
}
