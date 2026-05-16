<?php
// ============================================================
// API RÉSERVATIONS
// GET  /api/reservations.php        → mes réservations (client connecté)
// POST /api/reservations.php        → créer une réservation
// ============================================================

require_once __DIR__ . '/../includes/cors.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/session.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (!isLoggedIn()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Connexion requise.']);
        exit;
    }
    $stmt = $pdo->prepare("
        SELECT r.*, c.type, c.description, c.image 
        FROM reservations r
        JOIN chambres c ON r.chambre_id = c.id
        WHERE r.user_id = ?
        ORDER BY r.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
    exit;
}

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;

    $chambre_id  = (int)($data['chambre_id']  ?? 0);
    $nom         = trim($data['nom']          ?? '');
    $email       = trim($data['email']        ?? '');
    $telephone   = trim($data['telephone']    ?? '');
    $date_arrivee  = $data['date_arrivee']    ?? '';
    $date_depart   = $data['date_depart']     ?? '';

    if (!$chambre_id || empty($nom) || empty($email) || empty($date_arrivee) || empty($date_depart)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Tous les champs obligatoires doivent être remplis.']);
        exit;
    }

    // Vérifier disponibilité chambre
    $stmt = $pdo->prepare("SELECT statut FROM chambres WHERE id = ?");
    $stmt->execute([$chambre_id]);
    $chambre = $stmt->fetch();
    if (!$chambre || $chambre['statut'] !== 'disponible') {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Cette chambre n\'est pas disponible.']);
        exit;
    }

    $user_id = isLoggedIn() ? $_SESSION['user_id'] : null;

    $stmt = $pdo->prepare("
        INSERT INTO reservations (chambre_id, user_id, nom, email, telephone, date_arrivee, date_depart, statut)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'en attente')
    ");
    $stmt->execute([$chambre_id, $user_id, $nom, $email, $telephone, $date_arrivee, $date_depart]);

    echo json_encode(['success' => true, 'message' => 'Réservation créée avec succès ! Nous vous contacterons pour confirmation.']);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
?>
