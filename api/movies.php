<?php
require "db.php";

$rows = $pdo->query(
    "SELECT id, title, release_year, genre, score, type, cast_list, description, color, poster_path
     FROM movies ORDER BY id"
)->fetchAll();

// stessi nomi dei campi usati nel JavaScript
$out = array_map(fn($r) => [
    "id"     => (int) $r["id"],
    "title"  => $r["title"],
    "year"   => (int) $r["release_year"],
    "genre"  => $r["genre"],
    "score"  => (float) $r["score"],
    "type"   => $r["type"],
    "cast"   => $r["cast_list"],
    "desc"   => $r["description"],
    "color"  => $r["color"],
    "poster" => $r["poster_path"] ? "https://image.tmdb.org/t/p/w342" . $r["poster_path"] : null,
], $rows);

json_out($out);
