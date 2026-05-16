<?php
// ============================================================
// API MON-COMPTE
// GET /api/mon-compte.php          → infos + réservations
// POST /api/mon-compte.php         → modifier mot de passe
// ============================================================

require_once __DIR__ . '/../includes/cors.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/session.php';

// Protection : connexion obligatoire
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Connexion requise.']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

// ── GET : infos utilisateur + ses réservations ───────────────
if ($method === 'GET') {
    // Infos utilisateur
    $stmt = $pdo->prepare("SELECT id, nom, email, role, created_at FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    // Réservations de l'utilisateur
    $stmt2 = $pdo->prepare("
        SELECT r.id, r.date_arrivee, r.date_depart, r.statut, r.created_at,
               c.type AS chambre_type, c.prix, c.image
        FROM reservations r
        JOIN chambres c ON r.chambre_id = c.id
        WHERE r.user_id = ?
        ORDER BY r.created_at DESC
    ");
    $stmt2->execute([$_SESSION['user_id']]);
    $reservations = $stmt2->fetchAll();

    // Calcul du nombre de nuits pour chaque réservation
    foreach ($reservations as &$r) {
        $arrivee = new DateTime($r['date_arrivee']);
        $depart  = new DateTime($r['date_depart']);
        $nuits   = $arrivee->diff($depart)->days;
        $r['nuits'] = $nuits;
        $r['total'] = $nuits * floatval($r['prix']);
    }

    echo json_encode([
        'success'      => true,
        'user'         => $user,
        'reservations' => $reservations
    ]);
    exit;
}

// ── POST : modifier le mot de passe ─────────────────────────
if ($method === 'POST') {
    $data            = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $ancien_mdp      = trim($data['ancien_mdp']  ?? '');
    $nouveau_mdp     = trim($data['nouveau_mdp'] ?? '');
    $confirmer_mdp   = trim($data['confirmer_mdp'] ?? '');

    if (empty($ancien_mdp) || empty($nouveau_mdp) || empty($confirmer_mdp)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Tous les champs sont requis.']);
        exit;
    }

    if ($nouveau_mdp !== $confirmer_mdp) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Les nouveaux mots de passe ne correspondent pas.']);
        exit;
    }

    if (strlen($nouveau_mdp) < 6) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Le nouveau mot de passe doit faire au moins 6 caractères.']);
        exit;
    }

    // Vérifier l'ancien mot de passe
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($ancien_mdp, $user['password'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Ancien mot de passe incorrect.']);
        exit;
    }

    // Mettre à jour
    $hash = password_hash($nouveau_mdp, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
    $stmt->execute([$hash, $_SESSION['user_id']]);

    echo json_encode(['success' => true, 'message' => 'Mot de passe modifié avec succès !']);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
?>
