<?php
// Connessione al database + funzioni comuni a tutte le API
$DB_HOST = "localhost";
$DB_NAME = "plottwist";
$DB_USER = "root";   // utente predefinito di XAMPP
$DB_PASS = "";       // password vuota di default (solo in locale!)

header("Content-Type: application/json; charset=utf-8");

session_set_cookie_params(["httponly" => true, "samesite" => "Lax"]);
session_start();

function json_out($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    json_out(["error" => "Connessione al database non riuscita"], 500);
}

function body() {
    return json_decode(file_get_contents("php://input"), true) ?? [];
}

function require_login() {
    if (empty($_SESSION["user_id"])) {
        json_out(["error" => "Devi accedere per fare questa operazione"], 401);
    }
    return (int) $_SESSION["user_id"];
}

function start_user_session($id, $username) {
    session_regenerate_id(true);
    $_SESSION["user_id"] = (int) $id;
    $_SESSION["username"] = $username;
}
