CREATE TABLE demandes_reinitialisation (
    id INTEGER PRIMARY KEY,
    email_hash TEXT NOT NULL,
    ip_hash TEXT NOT NULL,
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_demandes_reinitialisation_email ON demandes_reinitialisation(email_hash, cree_le);
CREATE INDEX idx_demandes_reinitialisation_ip ON demandes_reinitialisation(ip_hash, cree_le);
