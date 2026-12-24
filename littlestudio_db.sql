-- Little Studio database
-- Import in phpMyAdmin

CREATE DATABASE IF NOT EXISTS littlestudio_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE littlestudio_db;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('user','organizer','admin') NOT NULL DEFAULT 'user',
    wants_host TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE venues (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    city ENUM('Sulaimani','Erbil') NOT NULL,
    area VARCHAR(100),
    map_link VARCHAR(255),
    photo VARCHAR(255)
);

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL
);

CREATE TABLE drinks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    venue_id INT NOT NULL,
    name VARCHAR(80) NOT NULL,
    FOREIGN KEY (venue_id) REFERENCES venues(id) ON DELETE CASCADE
);

CREATE TABLE workshops (
    id INT AUTO_INCREMENT PRIMARY KEY,
    organizer_id INT NOT NULL,
    venue_id INT NOT NULL,
    category_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    included VARCHAR(255) NOT NULL,
    price INT NOT NULL,
    image VARCHAR(255),
    season VARCHAR(30),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (organizer_id) REFERENCES users(id),
    FOREIGN KEY (venue_id) REFERENCES venues(id),
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

CREATE TABLE time_slots (
    id INT AUTO_INCREMENT PRIMARY KEY,
    workshop_id INT NOT NULL,
    slot_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    seats INT NOT NULL,
    FOREIGN KEY (workshop_id) REFERENCES workshops(id) ON DELETE CASCADE
);

CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    slot_id INT NOT NULL,
    drink_id INT NOT NULL,
    payment ENUM('cash','transfer') NOT NULL,
    receipt VARCHAR(255),
    status ENUM('pending','confirmed','cancelled') NOT NULL DEFAULT 'pending',
    piece_ready TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (slot_id) REFERENCES time_slots(id),
    FOREIGN KEY (drink_id) REFERENCES drinks(id)
);

CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    workshop_id INT NOT NULL,
    rating TINYINT NOT NULL,
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (workshop_id) REFERENCES workshops(id)
);

-- gallery photos
CREATE TABLE photos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    workshop_id INT NOT NULL,
    image VARCHAR(255) NOT NULL,
    caption VARCHAR(150),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (workshop_id) REFERENCES workshops(id) ON DELETE CASCADE
);

-- café table requests
CREATE TABLE venue_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    organizer_id INT NOT NULL,
    venue_id INT NOT NULL,
    request_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    people INT NOT NULL,
    note VARCHAR(255),
    status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (organizer_id) REFERENCES users(id),
    FOREIGN KEY (venue_id) REFERENCES venues(id) ON DELETE CASCADE
);

-- sample data


-- password for all: studio123
INSERT INTO users (name, email, phone, password, role) VALUES
('Admin', 'admin@littlestudio.test', '07701111111', '$2y$10$Dfto.8jB5MweBgG4GBYX.e94yPUo8Ju.U4AEuZWUrL.1Sd4kJz1xO', 'admin'),
('Shilan Organizer', 'organizer@littlestudio.test', '07702222222', '$2y$10$Dfto.8jB5MweBgG4GBYX.e94yPUo8Ju.U4AEuZWUrL.1Sd4kJz1xO', 'organizer'),
('Aram User', 'user@littlestudio.test', '07503333333', '$2y$10$Dfto.8jB5MweBgG4GBYX.e94yPUo8Ju.U4AEuZWUrL.1Sd4kJz1xO', 'user');

INSERT INTO venues (id, name, city, area) VALUES
(1, 'Catuccino Cat Café', 'Sulaimani', NULL),
(2, 'Mars Bakery & Cafe', 'Sulaimani', NULL),
(3, 'The Vintage Cafe', 'Sulaimani', NULL),
(4, 'TaTa Cafe', 'Sulaimani', NULL),
(5, 'Jan Coffee & Breakfast', 'Sulaimani', NULL),
(6, 'Xani Cafe & Breakfast', 'Sulaimani', NULL),
(7, 'Furry Cat Cafe', 'Erbil', NULL),
(8, 'Fabuela Cafe & Brunch', 'Erbil', NULL),
(9, 'Twenty Nine', 'Erbil', 'The Boulevard'),
(10, 'EL&N London (Erbil Avenue)', 'Erbil', 'Erbil Avenue'),
(11, 'Cafe Barbera', 'Erbil', NULL),
(12, 'Al Reef Cafe', 'Erbil', NULL);

INSERT INTO drinks (venue_id, name) VALUES
(1, 'Kurdish Qazwan coffee'), (1, 'Hot chocolate'), (1, 'Iced latte'),
(2, 'Peach iced tea'), (2, 'Latte'), (2, 'Hot chocolate'),
(3, 'Mocha'), (3, 'V60'), (3, 'Cold brew'),
(4, 'Iced Spanish latte'), (4, 'Latte'), (4, 'Tea'),
(9, 'Matcha latte'), (9, 'Iced latte'), (9, 'Tea'),
(8, 'Matcha latte'), (8, 'Fresh juice'), (8, 'Iced latte'),
(5, 'Iced latte'), (5, 'Spanish latte'), (5, 'Hot chocolate'), (5, 'Turkish coffee'), (5, 'Lemon mint'), (5, 'Tea'),
(6, 'Iced latte'), (6, 'Spanish latte'), (6, 'Hot chocolate'), (6, 'Turkish coffee'), (6, 'Lemon mint'), (6, 'Tea'),
(7, 'Iced latte'), (7, 'Spanish latte'), (7, 'Hot chocolate'), (7, 'Turkish coffee'), (7, 'Lemon mint'), (7, 'Tea'),
(10, 'Iced latte'), (10, 'Spanish latte'), (10, 'Hot chocolate'), (10, 'Turkish coffee'), (10, 'Lemon mint'), (10, 'Tea'),
(11, 'Iced latte'), (11, 'Spanish latte'), (11, 'Hot chocolate'), (11, 'Turkish coffee'), (11, 'Lemon mint'), (11, 'Tea'),
(12, 'Iced latte'), (12, 'Spanish latte'), (12, 'Hot chocolate'), (12, 'Turkish coffee'), (12, 'Lemon mint'), (12, 'Tea');

INSERT INTO categories (name) VALUES
('Clay & Pottery'), ('Painting'), ('Baking & Decorating'), ('Flowers & Plants'),
('Candles & Scents'), ('Handmade & Jewelry'), ('Languages'), ('Coffee & Skills'),
('Writing & Journaling');

-- workshops
INSERT INTO workshops (id, organizer_id, venue_id, category_id, title, description, included, price, season) VALUES
(1, 2, 1, 1, 'Clay Mug Making', 'Shape your own mug from air-dry clay, step by step. No experience needed. The mug dries for one week, then you pick it up from the café.', 'Clay, tools, apron, one drink', 15000, NULL),
(2, 2, 2, 3, 'Christmas Cookie Decorating', 'Decorate six gingerbread cookies with royal icing: snowflakes, trees and little houses. Take them home in a gift box.', '6 cookies, icing, gift box, one drink', 12000, 'Christmas'),
(3, 2, 4, 2, 'Canvas Painting Night', 'Paint the same picture together, one step at a time, with music and coffee. You leave with a finished canvas.', 'Canvas, paints, brushes, apron, one drink', 18000, NULL),
(4, 2, 3, 5, 'Candle Making', 'Pour your own scented soy candle in a glass jar. Choose from cinnamon, vanilla or pine.', 'Wax, jar, scent, wick, one drink', 20000, 'Christmas'),
(5, 2, 3, 9, 'Modern Calligraphy: Kurdish and Arabic Script', 'Learn the basic strokes with a brush pen, then write your name and a short line of poetry.', 'Brush pen, practice sheets, one drink', 15000, NULL),
(6, 2, 5, 6, 'Crochet Basics', 'Learn the chain and single stitch, and start a small winter coaster. Good for complete beginners.', 'Yarn, hook, one drink', 14000, 'Christmas'),
(7, 2, 7, 1, 'Cat Trinket Dish', 'Make a small clay ring dish shaped like a cat, with the café cats around you. Pick it up after one week.', 'Clay, tools, paint, one drink', 16000, NULL),
(8, 2, 8, 7, 'Korean Basics: Hangul and Greetings', 'Read and write the Korean alphabet and learn how to say hello, thank you and order a coffee.', 'Worksheet, one drink', 10000, NULL),
(9, 2, 9, 8, 'Latte Art for Beginners', 'Steam milk and pour your first heart and tulip with a barista. You drink everything you make.', 'Milk, espresso, one drink', 20000, NULL),
(10, 2, 10, 4, 'Hand-tied Bouquet Making', 'Build a hand-tied bouquet with fresh seasonal flowers, then wrap it in paper and ribbon.', 'Fresh flowers, wrapping, one drink', 25000, "Valentine's"),
(11, 2, 10, 3, 'Mini Cake Decorating', 'Decorate a small two-layer cake with buttercream hearts and piping.', 'Mini cake, buttercream, box, one drink', 22000, "Valentine's"),
(12, 2, 12, 7, 'French Café Phrases', 'Bonjour! Learn greetings, how to order a coffee and how to introduce yourself in French.', 'Phrase card, one drink', 10000, NULL),
(13, 2, 6, 2, 'Kurdish Pattern Coasters', 'Paint Kurdish patterns on four wooden coasters, just in time for Newroz.', '4 wooden coasters, paints, one drink', 15000, 'Newroz'),
(14, 2, 11, 6, 'Beaded Bracelet Making', 'Make two beaded bracelets: one for you and one for someone you love.', 'Beads, elastic, one drink', 12000, "Valentine's");

INSERT INTO time_slots (id, workshop_id, slot_date, start_time, end_time, seats) VALUES
(1, 1, '2027-01-08', '16:00', '18:00', 12),
(2, 1, '2027-01-15', '16:00', '18:00', 12),
(3, 2, '2026-12-24', '17:00', '19:00', 10),
(4, 2, '2026-12-26', '15:00', '17:00', 4),
(5, 3, '2027-01-09', '18:00', '20:30', 15),
(6, 3, '2027-01-23', '18:00', '20:30', 15),
(7, 4, '2026-12-30', '16:00', '18:00', 8),
(8, 4, '2027-01-06', '16:00', '18:00', 8),
(9, 5, '2027-01-16', '11:00', '13:00', 10),
(10, 6, '2027-01-10', '10:00', '12:00', 12),
(11, 7, '2027-01-08', '15:00', '17:00', 10),
(12, 7, '2027-01-22', '15:00', '17:00', 10),
(13, 8, '2027-01-14', '18:00', '19:30', 15),
(14, 9, '2027-01-07', '17:00', '19:00', 2),
(15, 9, '2027-01-21', '17:00', '19:00', 6),
(16, 10, '2027-02-12', '16:00', '18:00', 10),
(17, 10, '2027-02-13', '16:00', '18:00', 10),
(18, 11, '2027-02-11', '17:00', '19:00', 8),
(19, 12, '2027-01-20', '18:00', '19:30', 12),
(20, 13, '2027-03-18', '16:00', '18:00', 15),
(21, 13, '2027-03-19', '11:00', '13:00', 15),
(22, 14, '2027-02-06', '15:00', '17:00', 12);

-- requests
INSERT INTO venue_requests (organizer_id, venue_id, request_date, start_time, end_time, people, status)
SELECT workshops.organizer_id, workshops.venue_id, time_slots.slot_date, time_slots.start_time, time_slots.end_time, time_slots.seats, 'approved'
FROM time_slots JOIN workshops ON workshops.id = time_slots.workshop_id;

-- bookings
INSERT INTO bookings (user_id, slot_id, drink_id, payment, status) VALUES
(3, 4, 4, 'cash', 'confirmed'),
(3, 4, 5, 'cash', 'confirmed'),
(3, 4, 6, 'cash', 'pending'),
(3, 14, 13, 'cash', 'confirmed'),
(3, 14, 14, 'cash', 'confirmed');

-- past workshops
INSERT INTO time_slots (id, workshop_id, slot_date, start_time, end_time, seats) VALUES
(23, 1, '2026-12-11', '16:00', '18:00', 12),
(24, 3, '2026-12-12', '18:00', '20:30', 15);

INSERT INTO venue_requests (organizer_id, venue_id, request_date, start_time, end_time, people, status) VALUES
(2, 1, '2026-12-11', '16:00', '18:00', 12, 'approved'),
(2, 4, '2026-12-12', '18:00', '20:30', 15, 'approved');

INSERT INTO bookings (user_id, slot_id, drink_id, payment, status, piece_ready) VALUES
(3, 23, 1, 'cash', 'confirmed', 1),
(3, 24, 10, 'cash', 'confirmed', 0);

INSERT INTO reviews (user_id, workshop_id, rating, comment) VALUES
(3, 1, 5, 'My mug came out a bit crooked but I love it. The teacher was very patient.');

-- past Halloween workshop
INSERT INTO workshops (id, organizer_id, venue_id, category_id, title, description, included, price, season) VALUES
(15, 2, 4, 2, 'Halloween Pumpkin Painting', 'Paint a real pumpkin with acrylics: spooky faces, cats, or anything you like. Take it home for Halloween.', 'Pumpkin, paints, brushes, one drink', 13000, 'Halloween');

INSERT INTO time_slots (id, workshop_id, slot_date, start_time, end_time, seats) VALUES
(25, 15, '2026-10-30', '17:00', '19:00', 14);

INSERT INTO venue_requests (organizer_id, venue_id, request_date, start_time, end_time, people, status) VALUES
(2, 4, '2026-10-30', '17:00', '19:00', 14, 'approved');

INSERT INTO bookings (user_id, slot_id, drink_id, payment, status) VALUES
(3, 25, 10, 'cash', 'confirmed');


-- sample photos (Unsplash)
UPDATE workshops SET image = 'https://images.unsplash.com/photo-1536936812504-0e77dc3f0b40?w=900&q=80&auto=format&fit=crop' WHERE id = 1;
UPDATE workshops SET image = 'https://images.unsplash.com/photo-1639610806386-661d00972b55?w=900&q=80&auto=format&fit=crop' WHERE id = 2;
UPDATE workshops SET image = 'https://images.unsplash.com/photo-1541753866388-0b3c701627d3?w=900&q=80&auto=format&fit=crop' WHERE id = 3;
UPDATE workshops SET image = 'https://images.unsplash.com/photo-1601479604588-68d9e6d386b5?w=900&q=80&auto=format&fit=crop' WHERE id = 4;
UPDATE workshops SET image = 'https://images.unsplash.com/photo-1597401989360-07ff2c24c8d2?w=900&q=80&auto=format&fit=crop' WHERE id = 5;
UPDATE workshops SET image = 'https://images.unsplash.com/photo-1668072587859-f0f30c8fa938?w=900&q=80&auto=format&fit=crop' WHERE id = 6;
UPDATE workshops SET image = 'https://images.unsplash.com/photo-1577576223085-3eb295cd414f?w=900&q=80&auto=format&fit=crop' WHERE id = 7;
UPDATE workshops SET image = 'https://images.unsplash.com/photo-1592355591829-aaae33fcff1d?w=900&q=80&auto=format&fit=crop' WHERE id = 8;
UPDATE workshops SET image = 'https://images.unsplash.com/photo-1690609561635-f63c587b3aba?w=900&q=80&auto=format&fit=crop' WHERE id = 9;
UPDATE workshops SET image = 'https://images.unsplash.com/photo-1523694576729-dc99e9c0f9b4?w=900&q=80&auto=format&fit=crop' WHERE id = 10;
UPDATE workshops SET image = 'https://images.unsplash.com/photo-1586985289688-ca3cf47d3e6e?w=900&q=80&auto=format&fit=crop' WHERE id = 11;
UPDATE workshops SET image = 'https://images.unsplash.com/photo-1612366747681-e4ca6992b1e9?w=900&q=80&auto=format&fit=crop' WHERE id = 12;
UPDATE workshops SET image = 'https://images.unsplash.com/photo-1673339064408-874582612845?w=900&q=80&auto=format&fit=crop' WHERE id = 13;
UPDATE workshops SET image = 'https://images.unsplash.com/photo-1646070107254-3713cec279c1?w=900&q=80&auto=format&fit=crop' WHERE id = 14;
UPDATE workshops SET image = 'https://images.unsplash.com/photo-1728253455769-2d50bd320527?w=900&q=80&auto=format&fit=crop' WHERE id = 15;

-- gallery
INSERT INTO photos (workshop_id, image, caption, created_at) VALUES
(1, 'https://images.unsplash.com/photo-1598815272841-4e85a77e0a67?w=900&q=80&auto=format&fit=crop', 'Shaping the first mug of the night', '2026-12-11 18:10:00'),
(1, 'https://images.unsplash.com/photo-1590422749897-47036da0b0ff?w=900&q=80&auto=format&fit=crop', 'The mugs, one week later', '2026-12-18 12:00:00'),
(3, 'https://images.unsplash.com/photo-1636140367375-14d62c0818ea?w=900&q=80&auto=format&fit=crop', 'Mixing colors before the first brushstroke', '2026-12-12 19:20:00'),
(3, 'https://images.unsplash.com/photo-1658303234989-8d083cb31672?w=900&q=80&auto=format&fit=crop', 'Everyone painted the same flowers, all different', '2026-12-12 20:30:00'),
(15, 'https://images.unsplash.com/photo-1664566790208-937f8599385e?w=900&q=80&auto=format&fit=crop', 'Pumpkins waiting for paint', '2026-10-30 18:00:00'),
(15, 'https://images.unsplash.com/photo-1633331526957-b7e5e047e574?w=900&q=80&auto=format&fit=crop', 'Not every pumpkin has to be orange', '2026-10-30 19:40:00');

-- more guests and reviews (password studio123)
INSERT INTO users (id, name, email, phone, password, role) VALUES
(4, 'Lana Ahmed', 'lana@littlestudio.test', '07504444444', '$2y$10$Dfto.8jB5MweBgG4GBYX.e94yPUo8Ju.U4AEuZWUrL.1Sd4kJz1xO', 'user'),
(5, 'Rezhna Omar', 'rezhna@littlestudio.test', '07705555555', '$2y$10$Dfto.8jB5MweBgG4GBYX.e94yPUo8Ju.U4AEuZWUrL.1Sd4kJz1xO', 'user'),
(6, 'Dilan Karim', 'dilan@littlestudio.test', '07506666666', '$2y$10$Dfto.8jB5MweBgG4GBYX.e94yPUo8Ju.U4AEuZWUrL.1Sd4kJz1xO', 'user'),
(7, 'Sara Hassan', 'sara@littlestudio.test', '07707777777', '$2y$10$Dfto.8jB5MweBgG4GBYX.e94yPUo8Ju.U4AEuZWUrL.1Sd4kJz1xO', 'user');

INSERT INTO reviews (user_id, workshop_id, rating, comment) VALUES
(4, 1, 5, 'So relaxing. I want to come back and make a second mug.'),
(5, 1, 4, 'Lovely teacher, the clay was harder than it looks!'),
(4, 2, 5, 'The cookies were almost too pretty to eat. Almost.'),
(6, 2, 5, 'Came with my sister, we laughed the whole time.'),
(7, 2, 4, 'Very cozy, the hot chocolate was great too.'),
(5, 3, 5, 'I never painted before and I am proud of my canvas.'),
(6, 3, 4, 'Nice music and a really calm evening.'),
(7, 4, 5, 'My candle smells amazing, I gave it to my mom.'),
(4, 6, 4, 'Slow at first but I finished a little coaster.'),
(6, 9, 5, 'Finally made a heart! Worth every dinar.'),
(5, 9, 4, 'Fun, but I needed more milk to practice with.'),
(7, 10, 5, 'The flowers were so fresh and the bouquet lasted a week.'),
(4, 11, 5, 'Cute cake, tasty cake, happy me.'),
(6, 15, 5, 'Painted a black cat on my pumpkin, best night of October.'),
(7, 15, 4, 'Messy in the best way.');
