-- Jeu de donnees de demonstration pour "taxi_brousse"

-- Comptes de demonstration (mot de passe : Demo1234!), adresses deja verifiees.
INSERT INTO users (name, email, password_hash, role, email_verified_at) VALUES
('Admin', 'admin@taxibrousse.mg', '$2y$12$y12lSSnzxueWWlc1GNgcpeZzbL3azs476TRHZ9u08Ct/3RRR2RdAi', 'administrateur', CURRENT_TIMESTAMP),
('Gestionnaire', 'gestionnaire@taxibrousse.mg', '$2y$12$y12lSSnzxueWWlc1GNgcpeZzbL3azs476TRHZ9u08Ct/3RRR2RdAi', 'gestionnaire', CURRENT_TIMESTAMP),
('Agent guichet', 'guichet@taxibrousse.mg', '$2y$12$y12lSSnzxueWWlc1GNgcpeZzbL3azs476TRHZ9u08Ct/3RRR2RdAi', 'utilisateur', CURRENT_TIMESTAMP);

INSERT INTO categories (name, description) VALUES
('Kofmad Transport', 'Specialiste Tana Antsirabe Toamasina.'),
('Cotisse Transport', 'Specialiste Majunga - Antsiranana.'),
('Soatrans Transport', 'Specialiste Tana Fianaratsoa Toliara.');

INSERT INTO products (category_id, name, departure_city, arrival_city, price, duration_minutes, departure_time, seats_available, is_active) VALUES
(1, 'Antananarivo - Toamasina', 'Antananarivo', 'Toamasina', 35000.00, 360, '06:00:00', 18, 1),
(1, 'Antananarivo - Antsirabe', 'Antananarivo', 'Antsirabe', 15000.00, 150, '07:30:00', 14, 1),
(2, 'Antananarivo - Mahajanga', 'Antananarivo', 'Mahajanga', 45000.00, 600, '05:00:00', 18, 1),
(2, 'Antananarivo - Antsiranana', 'Antananarivo', 'Antsiranana', 80000.00, 1080, '04:00:00', 18, 1),
(3, 'Antananarivo - Fianarantsoa', 'Antananarivo', 'Fianarantsoa', 30000.00, 420, '06:30:00', 18, 1),
(3, 'Antananarivo - Toliara', 'Antananarivo', 'Toliara', 65000.00, 900, '05:30:00', 18, 1);

INSERT INTO customers (first_name, last_name, email, phone, cin, address) VALUES
('Lery', 'Rasolofo', 'lery.rasolofo@gmail.mg', '0341234567', '101012345678', 'Lot Antananarivo'),
('Elah', 'Ramanga', 'elah.ramanga@gmail.mg', '0331234567', '101023456789', 'Lot Toamasina'),
('Izy', 'Rafotsy', NULL, '0321234567', NULL, 'Lot Antsirabe'),
('Ledala', 'Ranaivo', 'ledala.ranaivo@gmail.mg', '0381234567', '101045678901', 'Lot Mahajanga');

-- Reservations de demonstration (niveau 3 : alertes et historique des statuts)
-- 1 : voyage passe encore "confirmee" -> alerte "reservation en retard"
-- 2 : depart dans 3 jours, 16 places sur 18 -> alerte "places presque epuisees"
INSERT INTO orders (customer_id, user_id, travel_date, status) VALUES
(1, 3, date('now', '-2 days'), 'confirmee'),
(2, 3, date('now', '+3 days'), 'en_attente');

INSERT INTO order_lines (order_id, product_id, quantity, unit_price) VALUES
(1, 1, 2, 35000.00),
(2, 3, 16, 45000.00);

INSERT INTO order_status_history (order_id, old_status, new_status, user_id) VALUES
(1, NULL, 'en_attente', 3),
(1, 'en_attente', 'confirmee', 3),
(2, NULL, 'en_attente', 3);
