<?php
/**
 * 物件实体知识库 API
 * SQLite 存储物件类别与客户自定义命名
 *
 * POST action = match    → 根据物件类别匹配已有实体
 * POST action = save     → 保存/更新实体到知识库
 * POST action = list     → 列出所有已知实体
 * POST action = delete   → 删除某个实体
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    $db = get_db();
    switch ($action) {
        case 'match':
            echo json_encode(handle_match($db));
            break;
        case 'save':
            echo json_encode(handle_save($db));
            break;
        case 'list':
            echo json_encode(handle_list($db));
            break;
        case 'delete':
            echo json_encode(handle_delete($db));
            break;
        default:
            http_response_code(400);
            echo json_encode(['error' => '未知的 action，可选值: match, save, list, delete']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

/**
 * 获取/初始化数据库连接
 */
function get_db() {
    $dbPath = defined('ENTITY_DB_PATH') ? ENTITY_DB_PATH : __DIR__ . '/../entities.db';

    try {
        $db = new PDO("sqlite:$dbPath");
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->exec("CREATE TABLE IF NOT EXISTS entities (
            id          TEXT PRIMARY KEY,
            category    TEXT NOT NULL,
            custom_name TEXT NOT NULL,
            description TEXT DEFAULT '',
            scene_hint  TEXT DEFAULT '',
            created_at  TEXT NOT NULL,
            updated_at  TEXT NOT NULL
        )");
        return $db;
    } catch (PDOException $e) {
        throw new Exception('数据库初始化失败: ' . $e->getMessage());
    }
}

/**
 * 匹配实体
 * POST: categories[] = ['盾构机', '配电箱']
 * 返回: [{category, custom_name, matched: true/false}]
 */
function handle_match($db) {
    $categories = $_POST['categories'] ?? [];
    if (is_string($categories)) {
        $categories = json_decode($categories, true) ?: [];
    }

    if (empty($categories)) {
        return ['success' => true, 'matches' => []];
    }

    // 查询所有已知的 category
    $placeholders = implode(',', array_fill(0, count($categories), '?'));
    $stmt = $db->prepare("SELECT * FROM entities WHERE category IN ($placeholders)");
    $stmt->execute($categories);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 按 category 分组（保留最新的一条）
    $matched = [];
    foreach ($rows as $row) {
        $cat = $row['category'];
        if (!isset($matched[$cat]) || $row['updated_at'] > $matched[$cat]['updated_at']) {
            $matched[$cat] = $row;
        }
    }

    // 组装结果：每个传入的 category 都有对应条目
    $results = [];
    foreach ($categories as $cat) {
        $results[] = [
            'category'    => $cat,
            'matched'     => isset($matched[$cat]),
            'custom_name' => $matched[$cat]['custom_name'] ?? null,
            'description' => $matched[$cat]['description'] ?? null,
            'entity_id'   => $matched[$cat]['id'] ?? null,
        ];
    }

    return ['success' => true, 'matches' => $results];
}

/**
 * 保存实体
 * POST: category, custom_name, description?, scene_hint?
 */
function handle_save($db) {
    $category    = trim($_POST['category'] ?? '');
    $customName  = trim($_POST['custom_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $sceneHint   = trim($_POST['scene_hint'] ?? '');

    if (empty($category)) {
        throw new Exception('category 不能为空', 400);
    }
    if (empty($customName)) {
        throw new Exception('custom_name 不能为空', 400);
    }

    $now = date('c');
    $id = 'ent_' . substr(md5($category . $customName . $now), 0, 12);

    // 尝试更新已有记录（同一 category + custom_name 视为同一实体）
    $stmt = $db->prepare("SELECT id FROM entities WHERE category = ? AND custom_name = ?");
    $stmt->execute([$category, $customName]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        $stmt = $db->prepare("UPDATE entities SET description = ?, scene_hint = ?, updated_at = ? WHERE id = ?");
        $stmt->execute([$description, $sceneHint, $now, $existing['id']]);
        $resultId = $existing['id'];
    } else {
        $stmt = $db->prepare("INSERT INTO entities (id, category, custom_name, description, scene_hint, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$id, $category, $customName, $description, $sceneHint, $now, $now]);
        $resultId = $id;
    }

    return [
        'success'   => true,
        'entity_id' => $resultId,
        'message'   => $existing ? '实体已更新' : '实体已保存',
    ];
}

/**
 * 列出所有实体
 */
function handle_list($db) {
    $stmt = $db->query("SELECT * FROM entities ORDER BY updated_at DESC");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    return ['success' => true, 'entities' => $rows, 'count' => count($rows)];
}

/**
 * 删除实体
 * POST: entity_id
 */
function handle_delete($db) {
    $entityId = trim($_POST['entity_id'] ?? '');
    if (empty($entityId)) {
        throw new Exception('entity_id 不能为空', 400);
    }

    $stmt = $db->prepare("DELETE FROM entities WHERE id = ?");
    $stmt->execute([$entityId]);
    return ['success' => true, 'message' => '实体已删除'];
}
