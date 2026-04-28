<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');

/**
 * Controller.php — Nilai Gizi App
 * Handles all DB operations for:
 *   - manufacturers, products, nutrition_facts, daily_value_percentage
 * PostgreSQL via PDO
 */

// ─────────────────────────────────────────────
// CONFIG
// ─────────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_PORT', '5432');
define('DB_NAME', 'Fantastic');
define('DB_USER', 'postgres');
define('DB_PASS', 'root');

// ─────────────────────────────────────────────
// HEADERS — JSON API
// ─────────────────────────────────────────────
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// ─────────────────────────────────────────────
// DATABASE CONNECTION
// ─────────────────────────────────────────────
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s',
            DB_HOST, DB_PORT, DB_NAME
        );
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            sendError(500, 'Koneksi database gagal: ' . $e->getMessage());
        }
    }
    return $pdo;
}

// ─────────────────────────────────────────────
// RESPONSE HELPERS
// ─────────────────────────────────────────────
function sendJSON(mixed $data, int $status = 200): void {
    http_response_code($status);
    echo json_encode(['success' => true, 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit();
}

function sendError(int $status, string $message): void {
    http_response_code($status);
    echo json_encode(['success' => false, 'error' => $message], JSON_UNESCAPED_UNICODE);
    exit();
}

function getPagination(): array {
    $page  = max(1, (int)($_GET['page']  ?? 1));
    $limit = min(100, max(1, (int)($_GET['limit'] ?? 20)));
    return [
        'limit'  => $limit,
        'offset' => ($page - 1) * $limit,
        'page'   => $page,
    ];
}

// ─────────────────────────────────────────────
// ROUTER ← INI YANG SEBELUMNYA HILANG
// ─────────────────────────────────────────────
$method = $_SERVER['REQUEST_METHOD'];

// Support dua mode: URL rewrite ATAU query string
if (isset($_GET['resource'])) {
    $resource = $_GET['resource'];
    $id       = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : null;
} else {
    $path     = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
    $segments = explode('/', $path);
    $apiIndex = array_search('api', $segments);
    if ($apiIndex === false) sendError(404, 'Invalid API path.');
    $resource = $segments[$apiIndex + 1] ?? null;
    $id       = isset($segments[$apiIndex + 2]) && is_numeric($segments[$apiIndex + 2])
                ? (int)$segments[$apiIndex + 2] : null;
}

// ✅ Switch ini yang hilang di versi kamu!
switch ($resource) {
    case 'products':      handleProducts($method, $id);      break;
    case 'manufacturers': handleManufacturers($method, $id); break;
    case 'nutrition':     handleNutrition($method, $id);     break;
    case 'daily-values':  handleDailyValues($method, $id);   break;
    case 'search':        handleSearch();                    break;
    case 'stats':         handleStats();                     break;
    default:              sendError(404, "Endpoint '$resource' tidak ditemukan.");
}

// ═════════════════════════════════════════════════════════════
// HANDLER: PRODUCTS
// ═════════════════════════════════════════════════════════════
function handleProducts(string $method, ?int $id): void {
    $db = getDB();

    switch ($method) {
        case 'GET':
            if ($id !== null) {
                $stmt = $db->prepare("
                    SELECT p.*,
                           m.manufacturer_name,
                           nf.energy_kcal, nf.protein_g, nf.carbohydrate_g,
                           nf.fat_g, nf.sugar_g, nf.sodium_mg, nf.fiber_g,
                           nf.lemak_jenuh, nf.lemak_total, nf.natrium, nf.serat_pangan,
                           dv.energy_percentage_dv, dv.protein_percentage_dv,
                           dv.carbohydrate_percentage_dv, dv.fat_percentage_dv,
                           dv.sodium_percentage_dv
                    FROM products p
                    LEFT JOIN manufacturers m    ON p.manufacturer_id = m.manufacturer_id
                    LEFT JOIN nutrition_facts nf ON p.product_id      = nf.product_id
                    LEFT JOIN daily_value_percentage dv ON p.product_id = dv.product_id
                    WHERE p.product_id = :id
                ");
                $stmt->execute([':id' => $id]);
                $row = $stmt->fetch();
                if (!$row) sendError(404, 'Produk tidak ditemukan.');
                sendJSON($row);
            }

            $pg    = getPagination();
            $manId = isset($_GET['manufacturer_id']) ? (int)$_GET['manufacturer_id'] : null;
            $where = $manId ? 'WHERE p.manufacturer_id = :mid' : '';

            $countStmt = $db->prepare("SELECT COUNT(*) FROM products p $where");
            if ($manId) $countStmt->execute([':mid' => $manId]);
            else $countStmt->execute();
            $total = (int)$countStmt->fetchColumn();

            $stmt = $db->prepare("
                SELECT p.product_id, p.product_name, p.serving_size,
                       m.manufacturer_name,
                       nf.energy_kcal, nf.protein_g, nf.fat_g, nf.carbohydrate_g
                FROM products p
                LEFT JOIN manufacturers m    ON p.manufacturer_id = m.manufacturer_id
                LEFT JOIN nutrition_facts nf ON p.product_id      = nf.product_id
                $where
                ORDER BY p.product_id
                LIMIT :lim OFFSET :off
            ");
            if ($manId) $stmt->bindValue(':mid', $manId, PDO::PARAM_INT);
            $stmt->bindValue(':lim', $pg['limit'],  PDO::PARAM_INT);
            $stmt->bindValue(':off', $pg['offset'], PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll();

            sendJSON([
                'items'       => $rows,
                'total'       => $total,
                'page'        => $pg['page'],
                'limit'       => $pg['limit'],
                'total_pages' => (int)ceil($total / $pg['limit']),
            ]);

        case 'POST':
            $body = json_decode(file_get_contents('php://input'), true);
            if (empty($body['product_name'])) sendError(400, 'product_name wajib diisi.');

            $db->beginTransaction();
            try {
                $stmt = $db->prepare("
                    INSERT INTO products (product_name, manufacturer_id, serving_size)
                    VALUES (:name, :mid, :size)
                    RETURNING product_id
                ");
                $stmt->execute([
                    ':name' => $body['product_name'],
                    ':mid'  => $body['manufacturer_id'] ?? null,
                    ':size' => $body['serving_size']    ?? null,
                ]);
                $newId = $stmt->fetchColumn();

                if (!empty($body['nutrition'])) {
                    $n = $body['nutrition'];
                    $stmt = $db->prepare("
                        INSERT INTO nutrition_facts
                            (product_id, energy_kcal, protein_g, carbohydrate_g, fat_g,
                             sugar_g, sodium_mg, fiber_g, lemak_jenuh, lemak_total, natrium, serat_pangan)
                        VALUES (:pid,:kcal,:pro,:carb,:fat,:sug,:sod,:fib,:lj,:lt,:nat,:sp)
                    ");
                    $stmt->execute([
                        ':pid'  => $newId,
                        ':kcal' => $n['energy_kcal']    ?? null,
                        ':pro'  => $n['protein_g']      ?? null,
                        ':carb' => $n['carbohydrate_g'] ?? null,
                        ':fat'  => $n['fat_g']          ?? null,
                        ':sug'  => $n['sugar_g']        ?? null,
                        ':sod'  => $n['sodium_mg']      ?? null,
                        ':fib'  => $n['fiber_g']        ?? null,
                        ':lj'   => $n['lemak_jenuh']    ?? null,
                        ':lt'   => $n['lemak_total']    ?? null,
                        ':nat'  => $n['natrium']        ?? null,
                        ':sp'   => $n['serat_pangan']   ?? null,
                    ]);
                }

                if (!empty($body['daily_values'])) {
                    $dv = $body['daily_values'];
                    $stmt = $db->prepare("
                        INSERT INTO daily_value_percentage
                            (product_id, energy_percentage_dv, protein_percentage_dv,
                             carbohydrate_percentage_dv, fat_percentage_dv,
                             sodium_percentage_dv, protein_dv, karbohidrat_total, energi)
                        VALUES (:pid,:e,:p,:c,:f,:s,:pdv,:k,:en)
                    ");
                    $stmt->execute([
                        ':pid' => $newId,
                        ':e'   => $dv['energy_percentage_dv']       ?? null,
                        ':p'   => $dv['protein_percentage_dv']      ?? null,
                        ':c'   => $dv['carbohydrate_percentage_dv'] ?? null,
                        ':f'   => $dv['fat_percentage_dv']          ?? null,
                        ':s'   => $dv['sodium_percentage_dv']       ?? null,
                        ':pdv' => $dv['protein_dv']                 ?? null,
                        ':k'   => $dv['karbohidrat_total']          ?? null,
                        ':en'  => $dv['energi']                     ?? null,
                    ]);
                }

                $db->commit();
                sendJSON(['product_id' => $newId, 'message' => 'Produk berhasil ditambahkan.'], 201);
            } catch (Exception $e) {
                $db->rollBack();
                sendError(500, 'Gagal menyimpan: ' . $e->getMessage());
            }

        case 'PUT':
            if (!$id) sendError(400, 'ID produk diperlukan.');
            $body = json_decode(file_get_contents('php://input'), true);

            $db->beginTransaction();
            try {
                if (!empty($body['product_name']) || isset($body['manufacturer_id']) || isset($body['serving_size'])) {
                    $fields = [];
                    $params = [':id' => $id];
                    if (!empty($body['product_name']))   { $fields[] = 'product_name = :name';   $params[':name'] = $body['product_name']; }
                    if (isset($body['manufacturer_id'])) { $fields[] = 'manufacturer_id = :mid'; $params[':mid']  = $body['manufacturer_id']; }
                    if (isset($body['serving_size']))    { $fields[] = 'serving_size = :size';   $params[':size'] = $body['serving_size']; }
                    $stmt = $db->prepare('UPDATE products SET ' . implode(', ', $fields) . ' WHERE product_id = :id');
                    $stmt->execute($params);
                }

                if (!empty($body['nutrition'])) {
                    $n = $body['nutrition'];
                    $stmt = $db->prepare("
                        UPDATE nutrition_facts SET
                            energy_kcal=:kcal, protein_g=:pro, carbohydrate_g=:carb,
                            fat_g=:fat, sugar_g=:sug, sodium_mg=:sod, fiber_g=:fib,
                            lemak_jenuh=:lj, lemak_total=:lt, natrium=:nat, serat_pangan=:sp
                        WHERE product_id=:pid
                    ");
                    $stmt->execute([
                        ':pid'  => $id,
                        ':kcal' => $n['energy_kcal']    ?? null,
                        ':pro'  => $n['protein_g']      ?? null,
                        ':carb' => $n['carbohydrate_g'] ?? null,
                        ':fat'  => $n['fat_g']          ?? null,
                        ':sug'  => $n['sugar_g']        ?? null,
                        ':sod'  => $n['sodium_mg']      ?? null,
                        ':fib'  => $n['fiber_g']        ?? null,
                        ':lj'   => $n['lemak_jenuh']    ?? null,
                        ':lt'   => $n['lemak_total']    ?? null,
                        ':nat'  => $n['natrium']        ?? null,
                        ':sp'   => $n['serat_pangan']   ?? null,
                    ]);
                }

                $db->commit();
                sendJSON(['message' => "Produk #$id berhasil diperbarui."]);
            } catch (Exception $e) {
                $db->rollBack();
                sendError(500, 'Gagal memperbarui: ' . $e->getMessage());
            }

        case 'DELETE':
            if (!$id) sendError(400, 'ID produk diperlukan.');
            $db->beginTransaction();
            try {
                $db->prepare('DELETE FROM daily_value_percentage WHERE product_id = ?')->execute([$id]);
                $db->prepare('DELETE FROM nutrition_facts WHERE product_id = ?')->execute([$id]);
                $db->prepare('DELETE FROM products WHERE product_id = ?')->execute([$id]);
                $db->commit();
                sendJSON(['message' => "Produk #$id berhasil dihapus."]);
            } catch (Exception $e) {
                $db->rollBack();
                sendError(500, 'Gagal menghapus: ' . $e->getMessage());
            }

        default:
            sendError(405, 'Method tidak diizinkan.');
    }
}

// ═════════════════════════════════════════════════════════════
// HANDLER: MANUFACTURERS
// ═════════════════════════════════════════════════════════════
function handleManufacturers(string $method, ?int $id): void {
    $db = getDB();

    switch ($method) {
        case 'GET':
            if ($id !== null) {
                $stmt = $db->prepare("SELECT * FROM manufacturers WHERE manufacturer_id = :id");
                $stmt->execute([':id' => $id]);
                $row = $stmt->fetch();
                if (!$row) sendError(404, 'Produsen tidak ditemukan.');
                sendJSON($row);
            }
            $stmt = $db->query("
                SELECT m.*, COUNT(p.product_id) AS total_products
                FROM manufacturers m
                LEFT JOIN products p ON m.manufacturer_id = p.manufacturer_id
                GROUP BY m.manufacturer_id
                ORDER BY total_products DESC
            ");
            sendJSON($stmt->fetchAll());

        case 'POST':
            $body = json_decode(file_get_contents('php://input'), true);
            if (empty($body['manufacturer_name'])) sendError(400, 'manufacturer_name wajib diisi.');
            $stmt = $db->prepare("INSERT INTO manufacturers (manufacturer_name) VALUES (:name) RETURNING manufacturer_id");
            $stmt->execute([':name' => $body['manufacturer_name']]);
            sendJSON(['manufacturer_id' => $stmt->fetchColumn(), 'message' => 'Produsen berhasil ditambahkan.'], 201);

        case 'PUT':
            if (!$id) sendError(400, 'ID produsen diperlukan.');
            $body = json_decode(file_get_contents('php://input'), true);
            if (empty($body['manufacturer_name'])) sendError(400, 'manufacturer_name wajib diisi.');
            $stmt = $db->prepare("UPDATE manufacturers SET manufacturer_name = :name WHERE manufacturer_id = :id");
            $stmt->execute([':name' => $body['manufacturer_name'], ':id' => $id]);
            sendJSON(['message' => "Produsen #$id berhasil diperbarui."]);

        case 'DELETE':
            if (!$id) sendError(400, 'ID produsen diperlukan.');
            $check = $db->prepare("SELECT COUNT(*) FROM products WHERE manufacturer_id = ?");
            $check->execute([$id]);
            if ((int)$check->fetchColumn() > 0) sendError(409, 'Tidak bisa menghapus: produsen masih memiliki produk.');
            $db->prepare("DELETE FROM manufacturers WHERE manufacturer_id = ?")->execute([$id]);
            sendJSON(['message' => "Produsen #$id berhasil dihapus."]);

        default:
            sendError(405, 'Method tidak diizinkan.');
    }
}

// ═════════════════════════════════════════════════════════════
// HANDLER: NUTRITION FACTS
// ═════════════════════════════════════════════════════════════
function handleNutrition(string $method, ?int $id): void {
    $db = getDB();

    if ($method === 'GET') {
        if (!$id) sendError(400, 'product_id diperlukan. Gunakan /api/nutrition/{product_id}');
        $stmt = $db->prepare("SELECT * FROM nutrition_facts WHERE product_id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) sendError(404, 'Data nutrisi tidak ditemukan.');
        sendJSON($row);
    }
    sendError(405, 'Gunakan endpoint /api/products untuk update nutrisi.');
}

// ═════════════════════════════════════════════════════════════
// HANDLER: DAILY VALUES
// ═════════════════════════════════════════════════════════════
function handleDailyValues(string $method, ?int $id): void {
    $db = getDB();

    if ($method === 'GET') {
        if (!$id) sendError(400, 'product_id diperlukan. Gunakan /api/daily-values/{product_id}');
        $stmt = $db->prepare("SELECT * FROM daily_value_percentage WHERE product_id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) sendError(404, 'Data %AKG tidak ditemukan.');
        sendJSON($row);
    }
    sendError(405, 'Gunakan endpoint /api/products untuk update %AKG.');
}

// ═════════════════════════════════════════════════════════════
// HANDLER: SEARCH
// ═════════════════════════════════════════════════════════════
function handleSearch(): void {
    $db  = getDB();
    $q   = trim($_GET['q'] ?? '');
    if (strlen($q) < 2) sendError(400, 'Query minimal 2 karakter.');

    $pg    = getPagination();
    $query = '%' . $q . '%';

    $countStmt = $db->prepare("
        SELECT COUNT(*) FROM products p
        LEFT JOIN manufacturers m ON p.manufacturer_id = m.manufacturer_id
        WHERE p.product_name ILIKE :q OR m.manufacturer_name ILIKE :q
    ");
    $countStmt->execute([':q' => $query]);
    $total = (int)$countStmt->fetchColumn();

    $stmt = $db->prepare("
        SELECT p.product_id, p.product_name, p.serving_size,
               m.manufacturer_name,
               nf.energy_kcal, nf.protein_g, nf.fat_g, nf.carbohydrate_g, nf.fiber_g
        FROM products p
        LEFT JOIN manufacturers m    ON p.manufacturer_id = m.manufacturer_id
        LEFT JOIN nutrition_facts nf ON p.product_id      = nf.product_id
        WHERE p.product_name ILIKE :q OR m.manufacturer_name ILIKE :q
        ORDER BY p.product_name
        LIMIT :lim OFFSET :off
    ");
    $stmt->bindValue(':q',   $query,      PDO::PARAM_STR);
    $stmt->bindValue(':lim', $pg['limit'],  PDO::PARAM_INT);
    $stmt->bindValue(':off', $pg['offset'], PDO::PARAM_INT);
    $stmt->execute();

    sendJSON([
        'query'       => $q,
        'items'       => $stmt->fetchAll(),
        'total'       => $total,
        'page'        => $pg['page'],
        'limit'       => $pg['limit'],
        'total_pages' => (int)ceil($total / $pg['limit']),
    ]);
}

// ═════════════════════════════════════════════════════════════
// HANDLER: STATS
// ═════════════════════════════════════════════════════════════
function handleStats(): void {
    $db = getDB();

    $stats = [];

    $stats['total_products']      = (int)$db->query("SELECT COUNT(*) FROM products")->fetchColumn();
    $stats['total_manufacturers'] = (int)$db->query("SELECT COUNT(*) FROM manufacturers")->fetchColumn();

    $row = $db->query("
        SELECT ROUND(AVG(energy_kcal)::numeric, 2)    AS avg_kcal,
               ROUND(AVG(protein_g)::numeric, 2)      AS avg_protein,
               ROUND(AVG(fat_g)::numeric, 2)          AS avg_fat,
               ROUND(AVG(carbohydrate_g)::numeric, 2) AS avg_carb
        FROM nutrition_facts
    ")->fetch();
    $stats['averages'] = $row;

    $stats['top_calories'] = $db->query("
        SELECT p.product_name, m.manufacturer_name, nf.energy_kcal
        FROM products p
        JOIN manufacturers m    ON p.manufacturer_id = m.manufacturer_id
        JOIN nutrition_facts nf ON p.product_id      = nf.product_id
        ORDER BY nf.energy_kcal DESC LIMIT 5
    ")->fetchAll();

    $stats['top_protein'] = $db->query("
        SELECT p.product_name, m.manufacturer_name, nf.protein_g
        FROM products p
        JOIN manufacturers m    ON p.manufacturer_id = m.manufacturer_id
        JOIN nutrition_facts nf ON p.product_id      = nf.product_id
        ORDER BY nf.protein_g DESC LIMIT 5
    ")->fetchAll();

    $stats['top_manufacturers'] = $db->query("
        SELECT m.manufacturer_name, COUNT(p.product_id) AS total
        FROM manufacturers m
        LEFT JOIN products p ON m.manufacturer_id = p.manufacturer_id
        GROUP BY m.manufacturer_name
        ORDER BY total DESC LIMIT 10
    ")->fetchAll();

    sendJSON($stats);
}