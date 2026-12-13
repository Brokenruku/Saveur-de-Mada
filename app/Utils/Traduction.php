<?php

declare(strict_types=1);

namespace App\Utils;

final class Traduction
{
    /** @var array<string,string> */
    private const MG = [
        'Accueil' => 'Fandraisana',
        'Connexion' => 'Hiditra',
        'Créer un compte' => 'Hamorona kaonty',
        'Clients' => 'Mpanjifa',
        'Commandes' => 'Kaomandy',
        'Tableau de bord' => 'Tabilao fanaraha-maso',
        'Comptes' => 'Kaonty',
        'Journal' => 'Diary',
        'Corbeille' => 'Fako',
        'Mon espace' => 'Ny kaontiko',
        'Se déconnecter' => 'Hivoaka',
        'Retrouvez et modifiez vos informations personnelles.' => 'Jereo sy ovay ny mombamomba anao.',
        'Informations personnelles' => 'Mombamomba anao',
        'Nom' => 'Anarana',
        'E-mail' => 'Adiresy mailaka',
        'Sécurité' => 'Fiarovana',
        'Mot de passe actuel' => 'Tenimiafina ankehitriny',
        'Nouveau mot de passe' => 'Tenimiafina vaovao',
        'Confirmer le nouveau mot de passe' => 'Hamarino ny tenimiafina vaovao',
        'Enregistrer les modifications' => 'Tehirizo ny fanovana',
        'Préférences' => 'Safidy',
        'Langue' => 'Fiteny',
        'Français' => 'Frantsay',
        'Malgache' => 'Malagasy',
        'Notifications' => 'Fampandrenesana',
        'Activées' => 'Alefa',
        'Désactivées' => 'Atsahatra',
        'Enregistrer les préférences' => 'Tehirizo ny safidy',
        'Créer une commande' => 'Hamorona kaomandy',
        'Filtrer par statut' => 'Sivana araka ny sata',
        'Tous les statuts' => 'Sata rehetra',
        'Brouillon' => 'Volavolan-dalàna',
        'Acceptée' => 'Ekena',
        'Terminée' => 'Vita',
        'Annulée' => 'Nofoanana',
        'Commandes en retard (7 jours minimum)' => 'Kaomandy tara (7 andro farafahakeliny)',
        'Aucune commande ne correspond à ces critères.' => 'Tsy misy kaomandy mifanaraka amin\'ireo fepetra ireo.',
        'Trier par date' => 'Alaharo araka ny daty',
        'Plus récentes' => 'Vaovao indrindra',
        'Plus anciennes' => 'Taloha indrindra',
        'Appliquer' => 'Ampiharo',
        'Effacer les filtres' => 'Fafao ny sivana',
        'Référence' => 'Laharana',
        'Client' => 'Mpanjifa',
        'Statut' => 'Sata',
        'Date' => 'Daty',
        'Total (Ar)' => 'Fitambarany (Ar)',
        'Actions' => 'Hetsika',
        'Précédent' => 'Teo aloha',
        'Suivant' => 'Manaraka',
        'Notre sélection d\'épices' => 'Ireo zava-manitra nofidinay',
        'Notre sélection' => 'Ireo nofidinay',
        'Les saveurs de' => 'Ny tsiron\'i',
        'Des épices choisies avec soin, pour donner du caractère à chaque plat.' => 'Zava-manitra voafantina tsara hanatsara ny sakafo rehetra.',
        'À découvrir' => 'Ho fantarina',
        'Rechercher' => 'Hikaroka',
        'Catégorie' => 'Sokajy',
        'Toutes les catégories' => 'Sokajy rehetra',
        'Trier par' => 'Alaharo araka ny',
        'Créer un produit' => 'Hamorona vokatra',
        'Aucun produit ne correspond à votre recherche.' => 'Tsy misy vokatra mifanaraka amin\'ny fikarohanao.',
        'Image à venir' => 'Mbola ho avy ny sary',
        'Nom (A à Z)' => 'Anarana (A hatramin\'ny Z)',
        'Nom (Z à A)' => 'Anarana (Z hatramin\'ny A)',
        'Prix croissant' => 'Vidiny miakatra',
        'Prix décroissant' => 'Vidiny midina',
    ];

    public static function traduire(string $texte, string $langue): string
    {
        return $langue === 'mg' ? (self::MG[$texte] ?? $texte) : $texte;
    }
}
