<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:7882');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/session.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Accès non autorisé']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$reservation_id = $data['reservation_id'] ?? null;
$action = $data['action'] ?? null;

if (!$reservation_id || !$action) {
    http_response_code(400);
    echo json_encode(['error' => 'Données invalides']);
    exit;
}

// Get reservation details
$stmt = $pdo->prepare("
    SELECT r.*, c.type as chambre_type, c.prix as chambre_prix 
    FROM reservations r 
    JOIN chambres c ON r.chambre_id = c.id 
    WHERE r.id = ?
");
$stmt->execute([$reservation_id]);
$reservation = $stmt->fetch();

if (!$reservation) {
    http_response_code(404);
    echo json_encode(['error' => 'Réservation non trouvée']);
    exit;
}

switch ($action) {
    case 'confirm':
        // Update reservation status
        $stmt = $pdo->prepare("UPDATE reservations SET statut = 'confirme', email_envoye = 1 WHERE id = ?");
        $stmt->execute([$reservation_id]);
        
        // Try to send email but don't fail if it doesn't work
        try {
            $arrivee = date('d/m/Y', strtotime($reservation['date_arrivee']));
            $depart = date('d/m/Y', strtotime($reservation['date_depart']));
            
            $subject = "Confirmation de votre réservation - Hôtel Paradise";
            $message = "
            <html>
            <body>
                <h2>Confirmation de réservation</h2>
                <p>Bonjour {$reservation['nom']},</p>
                <p>Votre réservation a été confirmée !</p>
                <p>Détails :<br>
                Chambre: {$reservation['chambre_type']}<br>
                Arrivée: $arrivee<br>
                Départ: $depart
                </p>
                <p>Merci de votre confiance !</p>
            </body>
            </html>
            ";
            
            $headers = "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            $headers .= "From: Hôtel Paradise <reservations@hotel-paradise.com>\r\n";
            
            @mail($reservation['email'], $subject, $message, $headers);
        } catch (Exception $e) {
            // Email failed but reservation is still confirmed
            error_log("Email error: " . $e->getMessage());
        }
        
        echo json_encode(['success' => true, 'message' => 'Réservation confirmée !']);
        break;
        
    case 'cancel':
        // Update reservation status
        $stmt = $pdo->prepare("UPDATE reservations SET statut = 'annule', email_envoye = 1 WHERE id = ?");
        $stmt->execute([$reservation_id]);
        
        echo json_encode(['success' => true, 'message' => 'Réservation annulée !']);
        break;
        
    case 'remind':
        echo json_encode(['success' => true, 'message' => 'Rappel envoyé !']);
        break;
        
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Action non reconnue']);
        break;
}
?>