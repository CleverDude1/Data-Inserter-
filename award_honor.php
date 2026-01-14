<?php
declare(strict_types=1);

require_once "db.php"; // PDO connection

// ---------- CONFIG ----------
$LOG_API_URL = "https://your-api-endpoint.example/log"; // external API

// ---------- INPUT ----------
$playerId = (int)($_POST['player_id'] ?? 0);
$baseXP   = (int)($_POST['honor_points'] ?? 0);
$reason   = trim($_POST['reason'] ?? '');

if ($playerId <= 0 || $baseXP <= 0 || $reason === '') {
    die("Invalid input");
}

// ---------- MULTIPLIER ----------
$finalXP = $baseXP * 10;

// ---------- UPDATE PLAYER ----------
$stmt = $pdo->prepare("
    UPDATE users
    SET honor_points = honor_points + ?
    WHERE id = ?
");
$stmt->execute([$finalXP, $playerId]);

// ---------- LOG TO DATABASE ----------
$logStmt = $pdo->prepare("
    INSERT INTO honor_logs (player_id, amount, reason, created_at)
    VALUES (?, ?, ?, NOW())
");
$logStmt->execute([$playerId, $finalXP, $reason]);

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
    CURLOPT_HTTPHEADER => [
        "Content-Type: application/json",
        "Content-Length: " . strlen($payload)
    ],
    CURLOPT_POSTFIELDS => $payload
]);

$response = curl_exec($ch);
curl_close($ch);

// ---------- DONE ----------
echo "XP awarded successfully.";
