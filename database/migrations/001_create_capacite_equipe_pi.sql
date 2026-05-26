-- Migration pour créer la table capacite_equipe_pi

CREATE TABLE capacite_equipe_pi (
    id SERIAL PRIMARY KEY,
    id_equipe INTEGER NOT NULL,
    pi_code VARCHAR(20) NOT NULL,
    points_mco NUMERIC(6, 2) DEFAULT 0,
    points_tnr NUMERIC(6, 2) DEFAULT 0,

    -- Contrainte pour s'assurer qu'il n'y a qu'une seule entrée par équipe et par PI
    CONSTRAINT unique_equipe_pi UNIQUE (id_equipe, pi_code),

    -- Clés étrangères pour garantir l'intégrité des données
    CONSTRAINT fk_equipe
        FOREIGN KEY(id_equipe)
        REFERENCES equipes(id_equipe)
        ON DELETE CASCADE,

    CONSTRAINT fk_pi
        FOREIGN KEY(pi_code)
        REFERENCES historique_pi(pi_code)
        ON DELETE CASCADE
);

-- Commentaire sur la table pour la documentation
COMMENT ON TABLE capacite_equipe_pi IS 'Stocke la capacité dédiée au MCO et au TNR pour chaque équipe et pour chaque Program Increment (PI).';
