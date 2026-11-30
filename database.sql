CREATE DATABASE IF NOT EXISTS plottwist CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE plottwist;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(30) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE movies (
  id INT PRIMARY KEY,
  tmdb_id INT NULL,
  title VARCHAR(200) NOT NULL,
  release_year SMALLINT NOT NULL,
  genre VARCHAR(100) NOT NULL,
  score DECIMAL(3,1) NOT NULL,
  type ENUM('FILM','SERIE') NOT NULL,
  cast_list VARCHAR(255) NOT NULL,
  description TEXT NOT NULL,
  color VARCHAR(30) NOT NULL DEFAULT '',
  poster_path VARCHAR(255) NULL,
  UNIQUE KEY uq_tmdb (type, tmdb_id)
);

-- una riga per ogni titolo salvato da un utente in una lista
CREATE TABLE user_lists (
  user_id INT NOT NULL,
  movie_id INT NOT NULL,
  list_type ENUM('favorites','watchlater','watched') NOT NULL,
  added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, movie_id, list_type),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE
);

CREATE TABLE user_genres (
  user_id INT NOT NULL,
  genre VARCHAR(30) NOT NULL,
  PRIMARY KEY (user_id, genre),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

INSERT INTO movies (id, title, release_year, genre, score, type, cast_list, description, color) VALUES
(1,'Dune: Parte Due',2024,'Fantascienza',8.7,'FILM','Timothée Chalamet, Zendaya, Rebecca Ferguson','Paul Atreides si unisce a Chani e ai Fremen mentre cerca vendetta contro i cospiratori che hanno distrutto la sua famiglia.','dune'),
(2,'The Batman',2022,'Azione · Crime',7.8,'FILM','Robert Pattinson, Zoë Kravitz, Paul Dano','Un Batman ancora giovane affronta un assassino che lascia una serie di indizi inquietanti per il vigilante di Gotham.','batman'),
(3,'Interstellar',2014,'Fantascienza · Drama',8.7,'FILM','Matthew McConaughey, Anne Hathaway, Jessica Chastain','Un gruppo di esploratori viaggia attraverso un wormhole alla ricerca di una nuova casa per l''umanità.','interstellar'),
(4,'Stranger Things',2016,'Serie · Mystery',8.6,'SERIE','Millie Bobby Brown, Finn Wolfhard, David Harbour','Una cittadina nasconde esperimenti segreti, sparizioni misteriose e un mondo parallelo pieno di pericoli.','stranger'),
(5,'The Grand Budapest Hotel',2014,'Commedia · Drama',8.1,'FILM','Ralph Fiennes, Tony Revolori, Saoirse Ronan','Le avventure del concierge di un celebre hotel europeo e del suo giovane protetto.','budapest'),
(6,'Spider-Man: Across the Spider-Verse',2023,'Animazione · Azione',8.6,'FILM','Shameik Moore, Hailee Steinfeld, Brian Tyree Henry','Miles Morales attraversa universi diversi e incontra una squadra di Spider-People.','spider'),
(7,'Oppenheimer',2023,'Drama · Storico',8.6,'FILM','Cillian Murphy, Emily Blunt, Robert Downey Jr.','La storia dello scienziato al centro del progetto che portò alla creazione della bomba atomica.','oppenheimer'),
(8,'Blade Runner 2049',2017,'Fantascienza · Noir',8.0,'FILM','Ryan Gosling, Harrison Ford, Ana de Armas','Un nuovo blade runner scopre un segreto che potrebbe cambiare il futuro della società.','blade');
