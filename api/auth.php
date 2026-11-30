<?php
require "db.php";

$action = $_GET["action"] ?? "";

if ($action === "me") {
    if (empty($_SESSION["user_id"])) json_out(["user" => null]);
    json_out(["user" => ["id" => $_SESSION["user_id"], "username" => $_SESSION["username"]]]);
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    json_out(["error" => "Metodo non consentito"], 405);
}

if ($action === "logout") {
    $_SESSION = [];
    session_destroy();
    json_out(["ok" => true]);
}

$data = body();
$username = trim($data["username"] ?? "");
$password = (string) ($data["password"] ?? "");

if ($action === "register") {
    if (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $username)) {
        json_out(["error" => "Username: da 3 a 30 caratteri (lettere, numeri, _ e .)"], 400);
    }
    if (strlen($password) < 6) {
        json_out(["error" => "La password deve avere almeno 6 caratteri"], 400);
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        json_out(["error" => "Username già in uso"], 409);
    }

    $stmt = $pdo->prepare("INSERT INTO users (username, password_hash) VALUES (?, ?)");
    $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
    $id = (int) $pdo->lastInsertId();

    start_user_session($id, $username);
    json_out(["user" => ["id" => $id, "username" => $username]], 201);
}

if ($action === "login") {
    $stmt = $pdo->prepare("SELECT id, username, password_hash FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user["password_hash"])) {
        json_out(["error" => "Username o password errati"], 401);
    }

    start_user_session($user["id"], $user["username"]);
    json_out(["user" => ["id" => (int) $user["id"], "username" => $user["username"]]]);
}

json_out(["error" => "Azione non valida"], 400);
