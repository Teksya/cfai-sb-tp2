-- Offres de démonstration. INSERT IGNORE avec des id fixes : relancer le seed ne crée pas de doublon.
INSERT IGNORE INTO servers (id, name, game, icon, description, cpu, ram_gb, storage_gb, datacenter, port, slots, price_per_month, stock) VALUES
(1, 'Minecraft Survie', 'Minecraft', 'forest', 'Serveur Java compatible plugins et mods, idéal pour jouer entre amis. Sauvegardes quotidiennes incluses.', '2 vCPU Intel Xeon', 4, 40, 'Paris', 25565, 20, 9.90, 10),
(2, 'Valheim Viking', 'Valheim', 'shield', 'Serveur dédié Valheim avec sauvegarde automatique et mise à jour en un clic.', '2 vCPU AMD EPYC', 8, 30, 'Francfort', 2456, 10, 14.90, 5),
(3, 'Rust Hardcore', 'Rust', 'build', 'Serveur Rust haute performance, wipe mensuel configurable et panneau de gestion.', '4 vCPU AMD EPYC', 16, 60, 'Londres', 28015, 100, 24.90, 3),
(4, 'Counter-Strike 2', 'Counter-Strike 2', 'sports_esports', 'Serveur CS2 à faible latence, idéal pour les entraînements et les matchs personnalisés.', '2 vCPU Intel Xeon', 8, 50, 'Paris', 27015, 24, 19.90, 8),
(5, 'ARK Survival', 'ARK: Survival Evolved', 'pets', 'Serveur ARK avec support des clusters et gestion des mods en un clic.', '4 vCPU AMD EPYC', 16, 100, 'Amsterdam', 7777, 70, 29.90, 2),
(6, 'Palworld Ranch', 'Palworld', 'bolt', 'Serveur Palworld dédié pour 32 joueurs maximum, avec sauvegardes automatiques.', '2 vCPU Intel Xeon', 8, 40, 'Francfort', 8211, 32, 17.90, 6);
