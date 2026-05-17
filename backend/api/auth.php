<?php
// ============================================================
// API AUTHENTIFICATION
// POST /api/auth.php?action=login    → connexion
// POST /api/auth.php?action=register → inscription
// GET  /api/auth.php?action=logout   → déconnexion
// GET  /api/auth.php?action=status   → état de session
// ============================================================
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:7882');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');
require_once __DIR__ . '/../includes/cors.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/session.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}
// ── STATUS : vérifier si connecté ───────────────────────────
if ($action === 'status') {
    if (isLoggedIn()) {
        echo json_encode([
            'logged_in'  => true,
            'is_admin'   => isAdmin(),
            'user'       => [
                'id'    => $_SESSION['user_id'],
                'nom'   => $_SESSION['nom'],
                'email' => $_SESSION['email'],
                'role'  => $_SESSION['role']
            ]
        ]);
    } else {
        echo json_encode([
            'logged_in'  => false,
            'is_admin'   => false,
            'user'       => null
        ]);
    }
    exit;
}

// ── LOGIN : connexion ────────────────────────────────────────
if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data     = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $email    = trim($data['email']    ?? '');
    $password = trim($data['password'] ?? '');

    if (empty($email) || empty($password)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Email et mot de passe requis.']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nom']     = $user['nom'];
        $_SESSION['email']   = $user['email'];
        $_SESSION['role']    = $user['role'];

        echo json_encode([
            'success'  => true,
            'message'  => 'Connexion réussie !',
            'role'     => $user['role'],
            'user'     => [
                'id'    => $user['id'],
                'nom'   => $user['nom'],
                'email' => $user['email'],
                'role'  => $user['role']
            ],
            'redirect' => $user['role'] === 'admin' ? '/hotel/hotel_fixed/frontend/admin/admin.html' : '/hotel/hotel_fixed/frontend/index.html'
        ]);
    } else {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Email ou mot de passe incorrect.']);
    }
    exit;
}

// ── REGISTER : inscription ───────────────────────────────────
if ($action === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data     = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $nom      = trim($data['nom']      ?? '');
    $email    = trim($data['email']    ?? '');
    $password = trim($data['password'] ?? '');

    if (empty($nom) || empty($email) || empty($password)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Tous les champs sont requis.']);
        exit;
    }

    if (strlen($password) < 6) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Mot de passe trop court (6 caractères minimum).']);
        exit;
    }

    // Vérifier si l'email existe déjà
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Cet email est déjà utilisé.']);
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (nom, email, password, role) VALUES (?, ?, ?, 'client')");
    $stmt->execute([$nom, $email, $hash]);

    echo json_encode(['success' => true, 'message' => 'Compte créé avec succès ! Vous pouvez vous connecter.']);
    exit;
}

// ── LOGOUT : déconnexion ─────────────────────────────────────
if ($action === 'logout') {
    session_destroy();
    echo json_encode(['success' => true, 'message' => 'Déconnecté avec succès.']);
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Action non reconnue.']);
?>