<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:7882');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/session.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $nom = trim($data['nom'] ?? '');
    $email = trim($data['email'] ?? '');
    $telephone = trim($data['telephone'] ?? '');
    $chambre_id = $data['chambre_id'] ?? null;
    $date_arrivee = $data['date_arrivee'] ?? null;
    $date_depart = $data['date_depart'] ?? null;
    
    // Validation
    if (empty($nom) || empty($email) || empty($chambre_id) || empty($date_arrivee) || empty($date_depart)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Tous les champs obligatoires sont requis.']);
        exit;
    }
    
    // Vérifier que la chambre existe et est disponible
    $stmt = $pdo->prepare("SELECT id, prix, statut FROM chambres WHERE id = ?");
    $stmt->execute([$chambre_id]);
    $chambre = $stmt->fetch();
    
    if (!$chambre) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Chambre non trouvée.']);
        exit;
    }
    
    if ($chambre['statut'] !== 'disponible') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Cette chambre n\'est pas disponible actuellement.']);
        exit;
    }
    
    // Vérifier que les dates sont valides
    $arrivee = new DateTime($date_arrivee);
    $depart = new DateTime($date_depart);
    $aujourdhui = new DateTime();
    $aujourdhui->setTime(0, 0, 0);
    
    if ($depart <= $arrivee) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'La date de départ doit être après la date d\'arrivée.']);
        exit;
    }
    
    if ($arrivee < $aujourdhui) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'La date d\'arrivée ne peut pas être dans le passé.']);
        exit;
    }
    
    // Vérifier les conflits de réservation pour cette chambre
    $stmt = $pdo->prepare("
        SELECT id FROM reservations 
        WHERE chambre_id = ? 
        AND statut != 'annule'
        AND (
            (date_arrivee <= ? AND date_depart > ?) OR
            (date_arrivee < ? AND date_depart >= ?) OR
            (date_arrivee >= ? AND date_depart <= ?)
        )
    ");
    $stmt->execute([$chambre_id, $date_depart, $date_arrivee, $date_depart, $date_arrivee, $date_arrivee, $date_depart]);
    
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Cette chambre est déjà réservée pour les dates sélectionnées.']);
        exit;
    }
    
    // Vérifier si l'utilisateur est connecté
    $user_id = null;
    if (isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];
    }
    
    // Insérer la réservation
    $stmt = $pdo->prepare("
        INSERT INTO reservations (nom, email, telephone, chambre_id, user_id, date_arrivee, date_depart, statut) 
        VALUES (?, ?, ?, ?, ?, ?, ?, 'en attente')
    ");
    $stmt->execute([$nom, $email, $telephone, $chambre_id, $user_id, $date_arrivee, $date_depart]);
    
    $reservation_id = $pdo->lastInsertId();
    
    // Envoyer un email de confirmation au client
    $nuits = $arrivee->diff($depart)->days;
    $total = $nuits * $chambre['prix'];
    
    $subject = "Confirmation de votre demande de réservation - Hôtel Paradise";
    $message = "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: 'Segoe UI', Arial, sans-serif; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #5c3d2e 0%, #7a5a4a 100%); color: #fff; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { padding: 30px; background: #f9f9f9; border-radius: 0 0 10px 10px; }
            .footer { text-align: center; padding: 20px; font-size: 12px; color: #666; }
            .highlight { color: #5c3d2e; font-weight: bold; }
            .status { display: inline-block; background: #ffc107; color: #333; padding: 5px 15px; border-radius: 20px; font-size: 12px; font-weight: bold; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>🏨 Hôtel Paradise</h2>
                <p style='font-size: 18px; margin: 0;'>Demande de réservation</p>
            </div>
            <div class='content'>
                <p>Bonjour <strong class='highlight'>" . htmlspecialchars($nom) . "</strong>,</p>
                <p>Nous avons bien reçu votre demande de réservation. Voici les détails :</p>
                
                <h3>📋 Détails de votre réservation :</h3>
                <ul style='line-height: 1.6;'>
                    <li><strong>Numéro de demande :</strong> #{$reservation_id}</li>
                    <li><strong>Chambre :</strong> " . htmlspecialchars($chambre_id) . "</li>
                    <li><strong>Date d'arrivée :</strong> " . date('d/m/Y', strtotime($date_arrivee)) . "</li>
                    <li><strong>Date de départ :</strong> " . date('d/m/Y', strtotime($date_depart)) . "</li>
                    <li><strong>Nombre de nuits :</strong> {$nuits}</li>
                    <li><strong>Prix total :</strong> {$total} DT</li>
                </ul>
                
                <p><strong>📌 Statut de votre demande :</strong> <span class='status'>En attente de confirmation</span></p>
                
                <p>Notre équipe va traiter votre demande dans les plus brefs délais. Vous recevrez un email de confirmation dès que votre réservation sera validée.</p>
                
                <p>Pour toute question, n'hésitez pas à nous contacter au +216 XX XXX XXX.</p>
                
                <p style='margin-top: 25px;'>✨ Merci de votre confiance !</p>
            </div>
            <div class='footer'>
                <p>Hôtel Paradise - Tél: +216 XX XXX XXX</p>
                <p>Email: contact@hotel-paradise.com</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: Hôtel Paradise <reservations@hotel-paradise.com>\r\n";
    $headers .= "Reply-To: contact@hotel-paradise.com\r\n";
    
    // Envoyer l'email (en production, utiliser SMTP)
    @mail($email, $subject, $message, $headers);
    
    // Envoyer aussi un email à l'admin pour notification
    $admin_subject = "Nouvelle réservation #{$reservation_id} - Hôtel Paradise";
    $admin_message = "
    <html>
    <head><style>body{font-family:Arial;}</style></head>
    <body>
        <h2>Nouvelle réservation</h2>
        <p><strong>Client :</strong> {$nom}</p>
        <p><strong>Email :</strong> {$email}</p>
        <p><strong>Téléphone :</strong> " . ($telephone ?: 'Non renseigné') . "</p>
        <p><strong>Chambre :</strong> #{$chambre_id}</p>
        <p><strong>Dates :</strong> " . date('d/m/Y', strtotime($date_arrivee)) . " -> " . date('d/m/Y', strtotime($date_depart)) . "</p>
        <p><strong>Total :</strong> {$total} DT</p>
        <p><a href='http://localhost:7882/hotel_fixed/frontend/admin/gerer-reservations.html'>Gérer les réservations</a></p>
    </body>
    </html>
    ";
    
    @mail('admin@hotel.tn', $admin_subject, $admin_message, $headers);
    
    echo json_encode([
        'success' => true,
        'message' => 'Votre réservation a été enregistrée avec succès ! Vous recevrez un email de confirmation sous 24h.',
        'reservation_id' => $reservation_id
    ]);
    
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
}
?>