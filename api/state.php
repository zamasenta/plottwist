<?php
require "db.php";
$uid = require_login();

$lists = ["favorites", "watchlater", "watched"];
$allowedGenres = ["Azione","Avventura","Commedia","Crime","Drama","Fantasy",
                  "Horror","Mystery","Romantico","Fantascienza","Thriller","Animazione"];

// GET: restituisce liste e gusti dell'utente
if ($_SERVER["REQUEST_METHOD"] === "GET") {
    $state = ["favorites" => [], "watchlater" => [], "watched" => [], "genres" => []];

    $stmt = $pdo->prepare("SELECT movie_id, list_type FROM user_lists WHERE user_id = ? ORDER BY added_at");
    $stmt->execute([$uid]);
    foreach ($stmt->fetchAll() as $r) {
        $state[$r["list_type"]][] = (int) $r["movie_id"];
    }

    $stmt = $pdo->prepare("SELECT genre FROM user_genres WHERE user_id = ?");
    $stmt->execute([$uid]);
    $state["genres"] = array_column($stmt->fetchAll(), "genre");

    json_out($state);
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    json_out(["error" => "Metodo non consentito"], 405);
}

$action = $_GET["action"] ?? "";
$data = body();

// POST ?action=toggle  {list, movie_id}: aggiunge o toglie un titolo da una lista
if ($action === "toggle") {
    $list = $data["list"] ?? "";
    $movieId = (int) ($data["movie_id"] ?? 0);

    if (!in_array($list, $lists, true)) json_out(["error" => "Lista non valida"], 400);

    $stmt = $pdo->prepare("SELECT id FROM movies WHERE id = ?");
    $stmt->execute([$movieId]);
    if (!$stmt->fetch()) json_out(["error" => "Titolo non trovato"], 404);

    $stmt = $pdo->prepare("DELETE FROM user_lists WHERE user_id = ? AND movie_id = ? AND list_type = ?");
    $stmt->execute([$uid, $movieId, $list]);

    if ($stmt->rowCount() > 0) {
        json_out(["active" => false]);   // c'era: rimosso
    }

    $stmt = $pdo->prepare("INSERT INTO user_lists (user_id, movie_id, list_type) VALUES (?, ?, ?)");
    $stmt->execute([$uid, $movieId, $list]);
    json_out(["active" => true]);        // non c'era: aggiunto
}

// POST ?action=genres  {genres: [...]}: salva i gusti
if ($action === "genres") {
    $chosen = array_values(array_intersect($allowedGenres, (array) ($data["genres"] ?? [])));

    $pdo->beginTransaction();
    $pdo->prepare("DELETE FROM user_genres WHERE user_id = ?")->execute([$uid]);
    $ins = $pdo->prepare("INSERT INTO user_genres (user_id, genre) VALUES (?, ?)");
    foreach ($chosen as $g) $ins->execute([$uid, $g]);
    $pdo->commit();

    json_out(["genres" => $chosen]);
}

json_out(["error" => "Azione non valida"], 400);
