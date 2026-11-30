-- Da eseguire UNA volta in phpMyAdmin (scheda SQL) se hai già importato la vecchia database.sql
USE plottwist;

ALTER TABLE movies
  ADD COLUMN tmdb_id INT NULL AFTER id,
  ADD COLUMN poster_path VARCHAR(255) NULL AFTER color,
  ADD UNIQUE KEY uq_tmdb (type, tmdb_id);

ALTER TABLE movies MODIFY color VARCHAR(30) NOT NULL DEFAULT '';
