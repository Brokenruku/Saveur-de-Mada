UPDATE utilisateurs
SET email_verifie_le = COALESCE(email_verifie_le, cree_le)
WHERE email_verifie_le IS NULL;

CREATE TABLE demandes_verification_email (
    id INTEGER PRIMARY KEY,
    email_hash TEXT NOT NULL,
    ip_hash TEXT NOT NULL,
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_demandes_verification_email_email
    ON demandes_verification_email(email_hash, cree_le);
CREATE INDEX idx_demandes_verification_email_ip
    ON demandes_verification_email(ip_hash, cree_le);
