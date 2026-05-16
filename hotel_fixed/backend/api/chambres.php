<?php
// ============================================================
// API CHAMBRES — CRUD complet
// GET    /api/chambres.php          → liste toutes les chambres
// GET    /api/chambres.php?id=X     → une chambre
// POST   /api/chambres.php          → ajouter (admin)
// PUT    /api/chambres.php          → modifier (admin)
// DELETE /api/chambres.php?id=X     → supprimer (admin)
// ============================================================

require_once __DIR__ . '/../includes/cors.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/session.php';

$method = $_SERVER['REQUEST_METHOD'];

// ── GET : récupérer chambres ─────────────────────────────────
if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $stmt = $pdo->prepare("SELECT * FROM chambres WHERE id = ?");
        $stmt->execute([(int)$_GET['id']]);
        $chambre = $stmt->fetch();
        if ($chambre) {
            echo json_encode(['success' => true, 'data' => $chambre]);
        } else {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Chambre non trouvée']);
        }
    } else {
        $stmt = $pdo->query("SELECT * FROM chambres ORDER BY id DESC");
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
    }
    exit;
}

// ── Vérification admin pour POST / PUT / DELETE ──────────────
if (!isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès refusé. Administrateur requis.']);
    exit;
}

// ── POST : ajouter une chambre ───────────────────────────────
if ($method === 'POST') {
    $type        = trim($_POST['type']        ?? '');
    $description = trim($_POST['description'] ?? '');
    $prix        = $_POST['prix']   ?? 0;
    $statut      = $_POST['statut'] ?? 'disponible';

    if (empty($type) || empty($prix)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Type et prix sont obligatoires.']);
        exit;
    }

    $image_nom = '';
    if (!empty($_FILES['image']['name'])) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $uploads_dir = __DIR__ . '/../../uploads/';
            if (!is_dir($uploads_dir)) mkdir($uploads_dir, 0755, true);
            $image_nom = uniqid('chambre_') . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], $uploads_dir . $image_nom);
        } else {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Format image non autorisé (jpg, jpeg, png, webp).']);
            exit;
        }
    }

    $stmt = $pdo->prepare("INSERT INTO chambres (type, description, prix, statut, image) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$type, $description, $prix, $statut, $image_nom]);

    echo json_encode(['success' => true, 'message' => 'Chambre ajoutée avec succès !', 'id' => $pdo->lastInsertId()]);
    exit;
}

// ── PUT : modifier une chambre ───────────────────────────────
if ($method === 'PUT' || ($method === 'POST' && isset($_POST['_method']) && $_POST['_method'] === 'PUT')) {
    // Support FormData via POST avec _method=PUT
    $data = ($method === 'PUT') ? json_decode(file_get_contents('php://input'), true) : $_POST;

    $id          = (int)($data['id']          ?? 0);
    $type        = trim($data['type']        ?? '');
    $description = trim($data['description'] ?? '');
    $prix        = $data['prix']   ?? 0;
    $statut      = $data['statut'] ?? 'disponible';

    if (!$id || empty($type) || empty($prix)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID, type et prix sont obligatoires.']);
        exit;
    }

    // Récupérer l'ancienne image
    $stmt = $pdo->prepare("SELECT image FROM chambres WHERE id = ?");
    $stmt->execute([$id]);
    $ancienne = $stmt->fetch();
    $image_nom = $ancienne ? $ancienne['image'] : '';

    // Nouvelle image uploadée ?
    if (!empty($_FILES['image']['name'])) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $uploads_dir = __DIR__ . '/../../uploads/';
            if (!is_dir($uploads_dir)) mkdir($uploads_dir, 0755, true);
            // Supprimer l'ancienne image
            if (!empty($image_nom) && file_exists($uploads_dir . $image_nom)) {
                unlink($uploads_dir . $image_nom);
            }
            $image_nom = uniqid('chambre_') . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], $uploads_dir . $image_nom);
        }
    }

    $stmt = $pdo->prepare("UPDATE chambres SET type=?, description=?, prix=?, statut=?, image=? WHERE id=?");
    $stmt->execute([$type, $description, $prix, $statut, $image_nom, $id]);

    echo json_encode(['success' => true, 'message' => 'Chambre modifiée avec succès !']);
    exit;
}

// ── DELETE : supprimer une chambre ───────────────────────────
if ($method === 'DELETE') {
    parse_str(file_get_contents('php://input'), $data);
    $id = (int)($_GET['id'] ?? $data['id'] ?? 0);

    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID manquant.']);
        exit;
    }

    // Supprimer l'image associée
    $stmt = $pdo->prepare("SELECT image FROM chambres WHERE id = ?");
    $stmt->execute([$id]);
    $chambre = $stmt->fetch();
    if ($chambre && !empty($chambre['image'])) {
        $f = __DIR__ . '/../../uploads/' . $chambre['image'];
        if (file_exists($f)) unlink($f);
    }

    $stmt = $pdo->prepare("DELETE FROM chambres WHERE id = ?");
    $stmt->execute([$id]);

    echo json_encode(['success' => true, 'message' => 'Chambre supprimée avec succès.']);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
?>
