<?php
// ============================================================
// API MESSAGES CONTACT
// ============================================================

// Headers CORS
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:7882');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

// Réponse aux requêtes OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Vérifier la méthode HTTP
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée. Utilisez POST.']);
    exit;
}

// Inclure la connexion à la base de données
require_once __DIR__ . '/../includes/db.php';

// Vérifier que la connexion PDO existe
if (!isset($pdo)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur de connexion à la base de données.']);
    exit;
}

// Récupérer les données
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Données JSON invalides.']);
    exit;
}

$nom = trim($data['nom'] ?? '');
$email = trim($data['email'] ?? '');
$sujet = trim($data['sujet'] ?? '');
$contenu = trim($data['message'] ?? ''); // Le frontend envoie "message" mais la table utilise "contenu"

// Validation
if (empty($nom) || empty($email) || empty($contenu)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Nom, email et message sont obligatoires.']);
    exit;
}

// Validation email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Adresse email invalide.']);
    exit;
}

try {
    // Insérer le message - Attention: la colonne s'appelle "contenu" pas "message"
    $stmt = $pdo->prepare("INSERT INTO messages (nom, email, sujet, contenu, lu) VALUES (?, ?, ?, ?, 0)");
    $result = $stmt->execute([$nom, $email, $sujet, $contenu]);
    
    if ($result) {
        echo json_encode([
            'success' => true, 
            'message' => 'Message envoyé avec succès ! Nous vous répondrons très bientôt.'
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'enregistrement.']);
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Erreur base de données: ' . $e->getMessage()
    ]);
}
?>