<?php
/**
 * RESTful API for Asset Management System
 * Version: 1.0
 * Provides JSON API endpoints for mobile and external integration
 */

require_once '../auth.php';
require_once '../config.php';

// API Configuration
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit;
}

// API Rate Limiting (simple implementation)
session_start();
$ip = $_SERVER['REMOTE_ADDR'];
$current_minute = floor(time() / 60);
$rate_key = "api_rate_{$ip}_{$current_minute}";

if (!isset($_SESSION[$rate_key])) {
    $_SESSION[$rate_key] = 0;
}

$_SESSION[$rate_key]++;

if ($_SESSION[$rate_key] > 100) { // 100 requests per minute
    http_response_code(429);
    echo json_encode(['error' => 'Rate limit exceeded']);
    exit;
}

// API Router
$request = $_SERVER['REQUEST_URI'];
$path = parse_url($request, PHP_URL_PATH);
$path = str_replace('/api', '', $path);
$method = $_SERVER['REQUEST_METHOD'];

// Remove trailing slash
$path = rtrim($path, '/');

try {
    switch ($path) {
        case '/assets':
            handleAssets($method);
            break;
        case '/assets/search':
            handleAssetSearch($method);
            break;
        case '/assets/qr':
            handleQRGeneration($method);
            break;
        case '/departments':
            handleDepartments($method);
            break;
        case '/maintenance':
            handleMaintenance($method);
            break;
        case '/transfers':
            handleTransfers($method);
            break;
        case '/statistics':
            handleStatistics($method);
            break;
        case '/upload':
            handleFileUpload($method);
            break;
        default:
            if (preg_match('/^\/assets\/(\d+)$/', $path, $matches)) {
                handleSingleAsset($method, $matches[1]);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Endpoint not found']);
            }
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error', 'message' => $e->getMessage()]);
}

// Asset Management Functions
function handleAssets($method) {
    global $pdo;
    
    switch ($method) {
        case 'GET':
            getAssets();
            break;
        case 'POST':
            createAsset();
            break;
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
    }
}

function getAssets() {
    global $pdo;
    
    // Pagination
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $limit = isset($_GET['limit']) ? min(100, max(1, (int)$_GET['limit'])) : 20;
    $offset = ($page - 1) * $limit;
    
    // Filters
    $filters = [];
    $params = [];
    
    if (isset($_GET['status'])) {
        $filters[] = "a.status = ?";
        $params[] = $_GET['status'];
    }
    
    if (isset($_GET['department_id'])) {
        $filters[] = "a.department_id = ?";
        $params[] = $_GET['department_id'];
    }
    
    if (isset($_GET['search'])) {
        $search = '%' . $_GET['search'] . '%';
        $filters[] = "(a.asset_tag LIKE ? OR a.description LIKE ? OR b.name LIKE ?)";
        $params = array_merge($params, [$search, $search, $search]);
    }
    
    $whereClause = !empty($filters) ? 'WHERE ' . implode(' AND ', $filters) : '';
    
    // Get total count
    $countSql = "SELECT COUNT(*) as total 
                 FROM assets a 
                 LEFT JOIN brands b ON a.brand_id = b.id 
                 $whereClause";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $total = $countStmt->fetch()['total'];
    
    // Get assets
    $sql = "SELECT 
                a.id, a.asset_tag, a.serial_number, a.description, a.status,
                a.purchase_price, a.purchase_date, a.current_location,
                at.name as type_name,
                b.name as brand_name,
                m.name as model_name,
                d.name as department_name,
                u.name as unit_name,
                a.created_at, a.updated_at
            FROM assets a
            LEFT JOIN asset_types at ON a.type_id = at.id
            LEFT JOIN brands b ON a.brand_id = b.id
            LEFT JOIN models m ON a.model_id = m.id
            LEFT JOIN departments d ON a.department_id = d.id
            LEFT JOIN units u ON a.unit_id = u.id
            $whereClause
            ORDER BY a.created_at DESC
            LIMIT ? OFFSET ?";
    
    $params[] = $limit;
    $params[] = $offset;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $assets = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'data' => $assets,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'pages' => ceil($total / $limit)
        ]
    ]);
}

function createAsset() {
    global $pdo;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Validation
    $required = ['asset_tag', 'type_id', 'description'];
    foreach ($required as $field) {
        if (empty($input[$field])) {
            http_response_code(400);
            echo json_encode(['error' => "Field '$field' is required"]);
            return;
        }
    }
    
    // Check if asset_tag is unique
    $checkStmt = $pdo->prepare('SELECT id FROM assets WHERE asset_tag = ?');
    $checkStmt->execute([$input['asset_tag']]);
    if ($checkStmt->fetch()) {
        http_response_code(409);
        echo json_encode(['error' => 'Asset tag already exists']);
        return;
    }
    
    $sql = "INSERT INTO assets (
                asset_tag, type_id, brand_id, model_id, department_id, unit_id,
                serial_number, description, purchase_price, purchase_date,
                current_location, status, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $params = [
        $input['asset_tag'],
        $input['type_id'],
        $input['brand_id'] ?? null,
        $input['model_id'] ?? null,
        $input['department_id'] ?? null,
        $input['unit_id'] ?? null,
        $input['serial_number'] ?? null,
        $input['description'],
        $input['purchase_price'] ?? null,
        $input['purchase_date'] ?? null,
        $input['current_location'] ?? null,
        $input['status'] ?? 'active',
        $_SESSION['user_id'] ?? 1
    ];
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    $assetId = $pdo->lastInsertId();
    
    // Log the creation
    logAssetHistory($assetId, 'created', null, 'Asset created via API', $_SESSION['user_id'] ?? 1);
    
    echo json_encode([
        'success' => true,
        'message' => 'Asset created successfully',
        'asset_id' => $assetId
    ]);
}

function handleSingleAsset($method, $assetId) {
    switch ($method) {
        case 'GET':
            getAsset($assetId);
            break;
        case 'PUT':
            updateAsset($assetId);
            break;
        case 'DELETE':
            deleteAsset($assetId);
            break;
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
    }
}

function getAsset($assetId) {
    global $pdo;
    
    $sql = "SELECT 
                a.*,
                at.name as type_name,
                b.name as brand_name,
                m.name as model_name,
                d.name as department_name,
                u.name as unit_name,
                assigned_user.full_name as assigned_to_name
            FROM assets a
            LEFT JOIN asset_types at ON a.type_id = at.id
            LEFT JOIN brands b ON a.brand_id = b.id
            LEFT JOIN models m ON a.model_id = m.id
            LEFT JOIN departments d ON a.department_id = d.id
            LEFT JOIN units u ON a.unit_id = u.id
            LEFT JOIN users assigned_user ON a.assigned_to = assigned_user.id
            WHERE a.id = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$assetId]);
    $asset = $stmt->fetch();
    
    if (!$asset) {
        http_response_code(404);
        echo json_encode(['error' => 'Asset not found']);
        return;
    }
    
    // Get asset images (tablosu henüz yok - gelecek özellik)
    // $imageStmt = $pdo->prepare('SELECT * FROM asset_images WHERE asset_id = ? ORDER BY is_primary DESC');
    // $imageStmt->execute([$assetId]);
    $asset['images'] = []; // Şimdilik boş array
    
    // Get maintenance history (tablosu henüz yok - gelecek özellik)
    // $maintenanceStmt = $pdo->prepare('SELECT * FROM maintenance_records WHERE asset_id = ? ORDER BY created_at DESC LIMIT 5');
    // $maintenanceStmt->execute([$assetId]);
    $asset['recent_maintenance'] = []; // Şimdilik boş array
    
    echo json_encode([
        'success' => true,
        'data' => $asset
    ]);
}

function handleAssetSearch($method) {
    global $pdo;
    
    if ($method !== 'GET') {
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        return;
    }
    
    $query = $_GET['q'] ?? '';
    
    if (strlen($query) < 2) {
        http_response_code(400);
        echo json_encode(['error' => 'Search query must be at least 2 characters']);
        return;
    }
    
    $searchTerm = '%' . $query . '%';
    
    $sql = "SELECT 
                a.id, a.asset_tag, a.description, a.status,
                b.name as brand_name,
                at.name as type_name,
                d.name as department_name
            FROM assets a
            LEFT JOIN brands b ON a.brand_id = b.id
            LEFT JOIN asset_types at ON a.type_id = at.id
            LEFT JOIN departments d ON a.department_id = d.id
            WHERE a.asset_tag LIKE ? 
               OR a.description LIKE ? 
               OR a.serial_number LIKE ?
               OR b.name LIKE ?
            ORDER BY 
                CASE 
                    WHEN a.asset_tag LIKE ? THEN 1
                    WHEN a.description LIKE ? THEN 2
                    ELSE 3
                END,
                a.asset_tag
            LIMIT 20";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm, $query . '%', $query . '%']);
    $results = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'data' => $results,
        'query' => $query
    ]);
}

function handleQRGeneration($method) {
    if ($method !== 'POST') {
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        return;
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    $assetId = $input['asset_id'] ?? null;
    
    if (!$assetId) {
        http_response_code(400);
        echo json_encode(['error' => 'Asset ID is required']);
        return;
    }
    
    // Generate QR code URL (you would integrate with a QR library)
    $qrData = json_encode([
        'type' => 'asset',
        'id' => $assetId,
        'url' => "https://yourdomain.com/asset/{$assetId}",
        'generated_at' => date('Y-m-d H:i:s')
    ]);
    
    // In a real implementation, you'd generate the actual QR code image
    $qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($qrData);
    
    echo json_encode([
        'success' => true,
        'qr_code_url' => $qrCodeUrl,
        'qr_data' => $qrData
    ]);
}

function handleStatistics($method) {
    global $pdo;
    
    if ($method !== 'GET') {
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        return;
    }
    
    // Get various statistics
    $stats = [];
    
    // Total assets by status
    $statusStmt = $pdo->query("
        SELECT status, COUNT(*) as count 
        FROM assets 
        GROUP BY status
    ");
    $stats['by_status'] = $statusStmt->fetchAll();
    
    // Assets by department
    $deptStmt = $pdo->query("
        SELECT d.name, COUNT(a.id) as count 
        FROM departments d 
        LEFT JOIN assets a ON d.id = a.department_id 
        GROUP BY d.id, d.name 
        ORDER BY count DESC
    ");
    $stats['by_department'] = $deptStmt->fetchAll();
    
    // Recent activity (last 30 days)
    $activityStmt = $pdo->query("
        SELECT DATE(created_at) as date, COUNT(*) as count 
        FROM assets 
        WHERE created_at >= DATE('now', '-30 days') 
        GROUP BY DATE(created_at) 
        ORDER BY date DESC
    ");
    $stats['recent_activity'] = $activityStmt->fetchAll();
    
    // Maintenance alerts (overdue)
    $maintenanceStmt = $pdo->query("
        SELECT COUNT(*) as overdue_count 
        FROM assets 
        WHERE next_maintenance < DATE('now') 
        AND status = 'active'
    ");
    $stats['maintenance_alerts'] = $maintenanceStmt->fetch()['overdue_count'];
    
    echo json_encode([
        'success' => true,
        'data' => $stats
    ]);
}

function logAssetHistory($assetId, $action, $oldValue, $newValue, $userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        INSERT INTO asset_history (asset_id, action_type, old_value, new_value, performed_by) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$assetId, $action, $oldValue, $newValue, $userId]);
}

// Authentication helper
function requireAuth() {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Authentication required']);
        exit;
    }
}

// Validation helpers
function validateInput($data, $rules) {
    $errors = [];
    
    foreach ($rules as $field => $rule) {
        if ($rule['required'] && empty($data[$field])) {
            $errors[] = "Field '$field' is required";
        }
        
        if (isset($rule['type']) && !empty($data[$field])) {
            switch ($rule['type']) {
                case 'email':
                    if (!filter_var($data[$field], FILTER_VALIDATE_EMAIL)) {
                        $errors[] = "Field '$field' must be a valid email";
                    }
                    break;
                case 'integer':
                    if (!is_numeric($data[$field])) {
                        $errors[] = "Field '$field' must be a number";
                    }
                    break;
            }
        }
        
        if (isset($rule['max_length']) && strlen($data[$field]) > $rule['max_length']) {
            $errors[] = "Field '$field' cannot be longer than {$rule['max_length']} characters";
        }
    }
    
    return $errors;
}
?>
