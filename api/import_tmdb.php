<?php
// Importa film e serie da TMDB nel database. Da eseguire UNA volta, in locale:
// http://localhost/plottwist/api/import_tmdb.php

$PAGINE_FILM  = 2;     // ogni pagina = 20 titoli (per ciascuna classifica: più votati e popolari)
$PAGINE_SERIE = 1;
$VERIFY_SSL   = true;  // metti false SOLO in locale se compare "SSL certificate problem"

if (PHP_SAPI !== "cli" && !in_array($_SERVER["REMOTE_ADDR"] ?? "", ["127.0.0.1", "::1"], true)) {
    http_response_code(403);
    exit("Questo script si può eseguire solo da localhost.");
}

require "db.php";
require "config.php";

header("Content-Type: text/plain; charset=utf-8");
set_time_limit(0);
while (ob_get_level()) ob_end_flush();

function say($text) {
    echo $text . "\n";
    flush();
}

// Chiamata all'API di TMDB (restituisce l'array decodificato)
function tmdb($path, $params = []) {
    global $VERIFY_SSL;
    $params = array_merge(["language" => "it-IT"], $params);
    $headers = ["Accept: application/json"];
    if (strlen(TMDB_API_KEY) > 40) {
        $headers[] = "Authorization: Bearer " . TMDB_API_KEY;   // token di accesso in lettura
    } else {
        $params["api_key"] = TMDB_API_KEY;                       // chiave API classica
    }

    $ch = curl_init("https://api.themoviedb.org/3" . $path . "?" . http_build_query($params));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_SSL_VERIFYPEER => $VERIFY_SSL,
        CURLOPT_SSL_VERIFYHOST => $VERIFY_SSL ? 2 : 0,
    ]);
    $res = curl_exec($ch);
    if ($res === false) {
        throw new Exception("Errore di rete: " . curl_error($ch));
    }
    $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    if ($code === 401) throw new Exception("Chiave API non valida (401). Controlla api/config.php", 401);
    if ($code !== 200) throw new Exception("TMDB ha risposto con errore $code", $code);
    return json_decode($res, true);
}

// "Dramma" -> "Drama" ecc., per avere gli stessi nomi dei generi del profilo
function genre_text($genres) {
    $rename = [
        "Dramma" => "Drama", "Mistero" => "Mystery",
        "Sci-Fi & Fantasy" => "Fantascienza", "Action & Adventure" => "Azione",
        "Guerra & Politica" => "Guerra",
    ];
    $names = array_map(fn($g) => $rename[$g["name"]] ?? $g["name"], array_slice($genres, 0, 2));
    return $names ? implode(" · ", $names) : "Altro";
}

try {
    // 1) elenco dei titoli da importare
    $sources = [
        ["movie", "/movie/top_rated", $PAGINE_FILM],
        ["movie", "/movie/popular",   $PAGINE_FILM],
        ["tv",    "/tv/top_rated",    $PAGINE_SERIE],
        ["tv",    "/tv/popular",      $PAGINE_SERIE],
    ];
    $items = [];
    foreach ($sources as [$kind, $path, $pages]) {
        for ($p = 1; $p <= $pages; $p++) {
            $data = tmdb($path, ["page" => $p]);
            foreach ($data["results"] ?? [] as $r) {
                $items["$kind:" . $r["id"]] = [$kind, $r["id"]];
            }
        }
    }
    say("Titoli trovati: " . count($items) . "\n");

    // 2) dettagli di ogni titolo e salvataggio nel database
    $nextId = (int) $pdo->query("SELECT COALESCE(MAX(id), 0) FROM movies")->fetchColumn() + 1;

    $findByTmdb  = $pdo->prepare("SELECT id FROM movies WHERE type = ? AND tmdb_id = ?");
    $findByTitle = $pdo->prepare("SELECT id FROM movies WHERE type = ? AND title = ? AND release_year = ? AND tmdb_id IS NULL");
    $link = $pdo->prepare("UPDATE movies SET tmdb_id = ?, poster_path = ? WHERE id = ?");
    $insert = $pdo->prepare(
        "INSERT INTO movies (id, tmdb_id, title, release_year, genre, score, type, cast_list, description, color, poster_path)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, '', ?)"
    );

    $inseriti = $collegati = $presenti = $saltati = 0;

    foreach ($items as [$kind, $tmdbId]) {
        try {
            $d = tmdb("/$kind/$tmdbId", ["append_to_response" => "credits"]);
        } catch (Exception $e) {
            if ($e->getCode() === 401) throw $e;
            $saltati++;
            say("- saltato ($kind $tmdbId): " . $e->getMessage());
            continue;
        }

        $isMovie = ($kind === "movie");
        $type    = $isMovie ? "FILM" : "SERIE";
        $title   = trim($isMovie ? ($d["title"] ?? "") : ($d["name"] ?? ""));
        $date    = $isMovie ? ($d["release_date"] ?? "") : ($d["first_air_date"] ?? "");
        $year    = (int) substr($date, 0, 4);
        $desc    = trim($d["overview"] ?? "");
        $poster  = $d["poster_path"] ?? null;

        // servono titolo, anno, trama in italiano e locandina
        if ($title === "" || !$year || $desc === "" || !$poster) {
            $saltati++;
            continue;
        }

        $findByTmdb->execute([$type, $tmdbId]);
        if ($findByTmdb->fetch()) { $presenti++; continue; }

        // se esiste già (uno degli 8 iniziali) lo collego a TMDB e gli aggiungo la locandina
        $findByTitle->execute([$type, $title, $year]);
        if ($row = $findByTitle->fetch()) {
            $link->execute([$tmdbId, $poster, $row["id"]]);
            $collegati++;
            say("= collegato: $title ($year)");
            continue;
        }

        $cast  = implode(", ", array_map(fn($c) => $c["name"], array_slice($d["credits"]["cast"] ?? [], 0, 3)));
        $score = min(9.9, round((float) ($d["vote_average"] ?? 0), 1));

        $insert->execute([
            $nextId++, $tmdbId, $title, $year, genre_text($d["genres"] ?? []),
            $score, $type, $cast, $desc, $poster,
        ]);
        $inseriti++;
        say("+ $title ($year)");
    }

    say("\nFINE. Inseriti: $inseriti | collegati ai già presenti: $collegati | già importati: $presenti | saltati: $saltati");
    say("Ora puoi eliminare api/import_tmdb.php.");
} catch (Exception $e) {
    say("\nERRORE: " . $e->getMessage());
    if (stripos($e->getMessage(), "SSL") !== false) {
        say("Suggerimento: se sei in locale, metti \$VERIFY_SSL = false; in cima a questo file.");
    }
}
