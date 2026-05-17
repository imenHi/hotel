<?php
// ============================================================
// CONNEXION BASE DE DONNÉES
// ============================================================
$host   = '127.0.0.1';
$dbname = 'hotel_paradise';
$user   = 'root';
$pass   = '';
$port   = 3307;

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    die(json_encode(['success' => false, 'message' => 'Erreur connexion BDD : ' . $e->getMessage()]));
}
?>
