<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:7882');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/session.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Accès non autorisé', 'session' => $_SESSION]);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stats = [];
    
    // Total reservations
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM reservations");
    $stats['total_reservations'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Reservations by status
    $stmt = $pdo->query("SELECT statut, COUNT(*) as count FROM reservations GROUP BY statut");
    $stats['reservations_by_status'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Total revenue
    $stmt = $pdo->query("
        SELECT SUM(c.prix * DATEDIFF(r.date_depart, r.date_arrivee)) as revenue 
        FROM reservations r 
        JOIN chambres c ON r.chambre_id = c.id 
        WHERE r.statut = 'confirmee'
    ");
    $stats['total_revenue'] = $stmt->fetch(PDO::FETCH_ASSOC)['revenue'] ?? 0;
    
    // Monthly reservations
    $stmt = $pdo->query("
        SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count 
        FROM reservations 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month ASC
    ");
    $stats['monthly_reservations'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Popular rooms
    $stmt = $pdo->query("
        SELECT c.type, COUNT(r.id) as reservations_count 
        FROM chambres c 
        LEFT JOIN reservations r ON c.id = r.chambre_id 
        GROUP BY c.id 
        ORDER BY reservations_count DESC 
        LIMIT 5
    ");
    $stats['popular_rooms'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Total messages
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM messages");
    $stats['total_messages'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Unread messages
    $stmt = $pdo->query("SELECT COUNT(*) as unread FROM messages WHERE lu = 0");
    $stats['unread_messages'] = $stmt->fetch(PDO::FETCH_ASSOC)['unread'];
    
    // Total users
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'client'");
    $stats['total_users'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Occupancy rate
    $stmt = $pdo->query("
        SELECT 
            COUNT(DISTINCT r.id) as occupied_days,
            (SELECT COUNT(*) FROM chambres) as total_rooms,
            DAY(LAST_DAY(NOW())) as days_in_month
        FROM reservations r 
        WHERE r.statut = 'confirmee'
        AND DATE_ADD(r.date_arrivee, INTERVAL 1 DAY) <= LAST_DAY(NOW())
        AND r.date_depart >= DATE_FORMAT(NOW(), '%Y-%m-01')
    ");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_possible = $result['total_rooms'] * $result['days_in_month'];
    $stats['occupancy_rate'] = $total_possible > 0 ? round(($result['occupied_days'] / $total_possible) * 100, 2) : 0;
    
    // Recent reservations
    $stmt = $pdo->query("
        SELECT r.*, c.type as room_type 
        FROM reservations r 
        JOIN chambres c ON r.chambre_id = c.id 
        ORDER BY r.created_at DESC 
        LIMIT 10
    ");
    $stats['recent_reservations'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($stats);
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Méthode non autorisée']);
}
?>