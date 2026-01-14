<?php
declare(strict_types=1);

require_once "db.php"; // PDO connection

// ---------- CONFIG ----------
$LOG_API_URL = "https://your-api-endpoint.example/log";

// ---------- INPUT ----------
$playerId = (int)($_POST['player_id'] ?? 0);
$inputXP  = (int)($_POST['honor_points'] ?? 0);
$reason   = trim($_POST['reason'] ?? '');

if ($playerId <= 0 || $inputXP <= 0 || $reason === '') {
    die("Invalid input");
}

// ---------- MULTIPLIER ----------
$finalXP = $inputXP * 10;

// ---------- CHECK PLAYER EXISTS ----------
$check = $pdo->prepare("SELECT id FROM users WHERE id = ? LIMIT 1");
$check->execute([$playerId]);

if ($check->rowCount() === 0) {
    die("Player ID not found.");
}

// ---------- ADD XP (IMPORTANT PART) ----------
$update = $pdo->prepare("
    UPDATE users
    SET honor_points = honor_points + ?
    WHERE id = ?
");
$update->execute([$finalXP, $playerId]);

// ---------- LOG TO DATABASE ----------
$log = $pdo->prepare("
    INSERT INTO honor_logs (player_id, amount, reason, created_at)
    VALUES (?, ?, ?, NOW())
");
$log->execute([$playerId, $finalXP, $reason]);

// ---------- SEND TO EXTERNAL API ----------
$payload = json_encode([
    "player_id" => $playerId,
    "amount"    => $finalXP,
    "reason"    => $reason
]);

$ch = curl_init($LOG_API_URL);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
    CURLOPT_POSTFIELDS => $payload
]);
curl_exec($ch);
curl_close($ch);

// ---------- SUCCESS ----------
echo "XP successfully added.";
