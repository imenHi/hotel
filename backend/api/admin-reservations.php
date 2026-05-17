<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:7882');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/session.php';

// Debug: Log session status
error_log('Session ID: ' . session_id());
error_log('User ID: ' . ($_SESSION['user_id'] ?? 'not set'));
error_log('Role: ' . ($_SESSION['role'] ?? 'not set'));

// Check if user is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Accès non autorisé', 'session' => $_SESSION]);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Get all reservations with room info
        $stmt = $pdo->prepare("
            SELECT r.*, c.type as chambre_type, c.prix as chambre_prix 
            FROM reservations r 
            JOIN chambres c ON r.chambre_id = c.id 
            ORDER BY r.created_at DESC
        ");
        $stmt->execute();
        $reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($reservations);
        break;
        
    case 'PUT':
        // Update reservation status
        $data = json_decode(file_get_contents('php://input'), true);
        $id = $data['id'] ?? null;
        $statut = $data['statut'] ?? null;
        
        if ($id && $statut) {
            $stmt = $pdo->prepare("UPDATE reservations SET statut = ? WHERE id = ?");
            $stmt->execute([$statut, $id]);
            echo json_encode(['success' => true]);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Données invalides']);
        }
        break;
        
    case 'DELETE':
        // Delete reservation
        $id = $_GET['id'] ?? null;
        if ($id) {
            $stmt = $pdo->prepare("DELETE FROM reservations WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true]);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'ID requis']);
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Méthode non autorisée']);
        break;
}
?>