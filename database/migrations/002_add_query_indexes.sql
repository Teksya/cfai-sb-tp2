-- Index alignés sur les requêtes réelles (vérifiés avec EXPLAIN, voir DOCUMENTATION.md § 8) :
-- stock disponible (Server::QUERY), locations d'un utilisateur triées par date (Rental::forUser),
-- code de vérification d'un utilisateur pour un usage (VerificationCode).

-- migrate:up
ALTER TABLE rentals
    ADD INDEX rentals_availability (server_id, status, end_date),
    ADD INDEX rentals_user_start (user_id, start_date);

ALTER TABLE verification_codes
    ADD INDEX verification_codes_user_purpose (user_id, purpose);

-- migrate:down
-- Les index simples des clés étrangères sont recréés d'abord : MySQL a pu les supprimer au profit des index composés.
ALTER TABLE rentals
    ADD INDEX server_id (server_id),
    ADD INDEX user_id (user_id),
    DROP INDEX rentals_availability,
    DROP INDEX rentals_user_start;

ALTER TABLE verification_codes
    ADD INDEX user_id (user_id),
    DROP INDEX verification_codes_user_purpose;
