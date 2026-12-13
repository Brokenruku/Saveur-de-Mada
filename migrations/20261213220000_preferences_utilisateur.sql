CREATE TABLE preferences_utilisateur (
    id_utilisateur INTEGER PRIMARY KEY,
    langue TEXT NOT NULL DEFAULT 'fr',
    notifications_activees INTEGER NOT NULL DEFAULT 1 CHECK (notifications_activees IN (0, 1)),
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

INSERT INTO preferences_utilisateur (id_utilisateur, langue, notifications_activees)
SELECT id, langue, notifications_activees FROM utilisateurs;
