<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\TentativeConnexion;
use App\Model\Utilisateur;
use flight\Session;

final class Authentification
{
    private Utilisateur $utilisateurs;
    private TentativeConnexion $tentatives;
    private Session $session;
    private bool $connexionAdresseNonVerifiee = false;

    public function __construct(Utilisateur $utilisateurs, TentativeConnexion $tentatives, Session $session)
    {
        $this->utilisateurs = $utilisateurs;
        $this->tentatives = $tentatives;
        $this->session = $session;
    }

    public function jetonCsrf(): string
    {
        $jeton = $this->session->get('csrf');
        if (!is_string($jeton) || $jeton === '') {
            $jeton = bin2hex(random_bytes(32));
            $this->session->set('csrf', $jeton);
        }
        return $jeton;
    }

    /** @param mixed $jeton */
    public function verifierCsrf($jeton): bool
    {
        $attendu = $this->session->get('csrf');
        return is_string($attendu) && $attendu !== '' && is_string($jeton)
            && hash_equals($attendu, $jeton);
    }

    public function inscrire(string $nom, string $email, string $motDePasse): bool
    {
        $hash = password_hash($motDePasse, PASSWORD_DEFAULT);
        if (!$this->utilisateurs->creer($nom, $email, $hash, 'user')) {
            return false;
        }
        $this->session->set('inscription_reussie', true);
        return true;
    }

    public function inscriptionConfirmee(): bool
    {
        $reussie = $this->session->get('inscription_reussie') === true;
        $this->session->delete('inscription_reussie');
        return $reussie;
    }

    public function connexionLimitee(string $email, string $ip): bool
    {
        $resultat = $this->tentatives->compterEchecsRecents(
            hash('sha256', strtolower($email)),
            hash('sha256', $ip)
        );
        return $resultat['identifiant'] >= 5 || $resultat['ip'] >= 30;
    }

    public function connecter(string $email, string $motDePasse, string $ip): bool
    {
        $this->connexionAdresseNonVerifiee = false;
        $utilisateur = $this->utilisateurs->trouverPourConnexion($email);

        // A fixed hash keeps the verification path comparable for unknown accounts.
        $hash = is_array($utilisateur) && is_string($utilisateur['mot_de_passe_hash'])
            ? $utilisateur['mot_de_passe_hash']
            : '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        $identifiantsValides = password_verify($motDePasse, $hash) && is_array($utilisateur);
        $this->connexionAdresseNonVerifiee = $identifiantsValides && !$utilisateur['email_verifie'];
        $valide = $identifiantsValides && $utilisateur['email_verifie'];
        $this->tentatives->enregistrer(
            hash('sha256', strtolower($email)),
            hash('sha256', $ip),
            $valide
        );

        if (!$valide || !is_array($utilisateur)) {
            return false;
        }

        $this->session->regenerate(true);
        $this->session->set('utilisateur_id', (int) $utilisateur['id']);
        $this->session->set('auth_empreinte', hash('sha256', $hash));
        $this->session->delete('csrf');
        return true;
    }

    public function derniereConnexionEmailNonVerifie(): bool
    {
        return $this->connexionAdresseNonVerifiee;
    }

    /** @return array{id:int,nom:string,email:string,role:string}|null */
    public function utilisateur(): ?array
    {
        $id = $this->session->get('utilisateur_id');
        if (!is_int($id) || $id <= 0) {
            return null;
        }

        $utilisateur = $this->utilisateurs->trouverActifParId($id);
        $hash = $this->utilisateurs->hashMotDePasseActif($id);
        $empreinte = $this->session->get('auth_empreinte');
        if ($utilisateur === null || $hash === null || !is_string($empreinte)
            || !hash_equals(hash('sha256', $hash), $empreinte)) {
            $this->session->delete('utilisateur_id');
            $this->session->delete('auth_empreinte');
            return null;
        }

        return $utilisateur;
    }

    public function emailDisponible(string $email, int $id): bool
    {
        return $this->utilisateurs->emailDisponible($email, $id);
    }

    public function verifierMotDePasseActuel(int $id, string $motDePasse): bool
    {
        $hash = $this->utilisateurs->hashMotDePasseActif($id);
        return $hash !== null && password_verify($motDePasse, $hash);
    }

    public function modifierCompte(
        int $id,
        string $nom,
        string $motDePasseActuel,
        ?string $nouveauMotDePasse
    ): bool {
        $hashActuel = $this->utilisateurs->hashMotDePasseActif($id);
        if ($hashActuel === null || !password_verify($motDePasseActuel, $hashActuel)) {
            return false;
        }

        $nouveauHash = $nouveauMotDePasse === null
            ? null
            : password_hash($nouveauMotDePasse, PASSWORD_DEFAULT);
        $modifie = $this->utilisateurs->modifierProfil($id, $nom, $hashActuel, $nouveauHash);

        if ($modifie && $nouveauHash !== null) {
            $this->session->regenerate(true);
            $this->session->delete('csrf');
            $this->session->set('auth_empreinte', hash('sha256', $nouveauHash));
        }

        return $modifie;
    }

    public function deconnecter(): void
    {
        $this->session->clear();
        $this->session->regenerate(true);
    }
}