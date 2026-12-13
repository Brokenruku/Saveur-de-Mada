CREATE TABLE historique_statuts_commandes (
    id INTEGER,
    id_commande INTEGER NOT NULL,
    ancien_statut TEXT NOT NULL,
    nouveau_statut TEXT NOT NULL,
    id_utilisateur INTEGER NOT NULL,
    change_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_historique_statuts_commandes PRIMARY KEY (id),
    CONSTRAINT fk_historique_statuts_commande FOREIGN KEY (id_commande)
        REFERENCES commandes(id) ON DELETE RESTRICT,
    CONSTRAINT fk_historique_statuts_utilisateur FOREIGN KEY (id_utilisateur)
        REFERENCES utilisateurs(id) ON DELETE RESTRICT,
    CONSTRAINT ck_historique_statuts_ancien CHECK
        (ancien_statut IN ('draft', 'confirmed', 'completed', 'cancelled')),
    CONSTRAINT ck_historique_statuts_nouveau CHECK
        (nouveau_statut IN ('draft', 'confirmed', 'completed', 'cancelled'))
);

CREATE INDEX idx_historique_statuts_commande
    ON historique_statuts_commandes(id_commande, change_le, id);
