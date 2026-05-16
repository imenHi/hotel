<?php
// ============================================================
// API MESSAGES CONTACT
// POST /api/contact.php → envoyer un message
// ============================================================

require_once __DIR__ . '/../includes/cors.php';
require_once __DIR__ . '/../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

$data    = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$nom     = trim($data['nom']     ?? '');
$email   = trim($data['email']   ?? '');
$sujet   = trim($data['sujet']   ?? '');
$message = trim($data['message'] ?? '');

if (empty($nom) || empty($email) || empty($message)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Nom, email et message sont obligatoires.']);
    exit;
}

$stmt = $pdo->prepare("INSERT INTO messages (nom, email, sujet, message, lu) VALUES (?, ?, ?, ?, 0)");
$stmt->execute([$nom, $email, $sujet, $message]);

echo json_encode(['success' => true, 'message' => 'Message envoyé avec succès ! Nous vous répondrons très bientôt.']);
?>
