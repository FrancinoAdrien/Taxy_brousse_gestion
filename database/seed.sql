-- Jeu de donnees de demonstration pour "taxi_brousse"

INSERT INTO users (name, email, password_hash, role) VALUES
('Admin', 'admin@taxibrousse.mg', '$2y$12$y12lSSnzxueWWlc1GNgcpeZzbL3azs476TRHZ9u08Ct/3RRR2RdAi', 'administrateur');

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
