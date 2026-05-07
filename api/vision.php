<?php
/**
 * 物件视觉识别 API
 * 调用豆包 Vision API 识别图片中的物件
 *
 * POST multipart/form-data
 *   image: 图片文件
 * 返回: { success, objects: [{name, description}], raw }
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => '仅支持 POST 请求']);
    exit;
}

require_once __DIR__ . '/../config.php';

if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['error' => '请上传图片文件']);
    exit;
}

$file = $_FILES['image'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mimeType, ALLOWED_IMAGE_TYPES)) {
    http_response_code(400);
    echo json_encode(['error' => '不支持的图片格式，仅支持 JPG/PNG/WEBP']);
    exit;
}

$imageData = file_get_contents($file['tmp_name']);
$base64Image = base64_encode($imageData);

try {
    $result = call_doubao_vision($base64Image);
    echo json_encode($result);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

/**
 * 调用豆包 Vision API
 */
function call_doubao_vision($base64Image) {
    $payload = [
        'model' => DOUBAO_API_MODEL,
        'messages' => [
            [
                'role' => 'user',
                'content' => [
                    [
                        'type' => 'image_url',
                        'image_url' => [
                            'url' => 'data:image/jpeg;base64,' . $base64Image
                        ]
                    ],
                    [
                        'type' => 'text',
                        'text' => '请仔细分析这张图片，列出图中所有可见的设备、机械或物体。以 JSON 数组格式返回，每个元素包含：name（物体名称，中文）、description（简短描述，10字以内）。只返回 JSON，不要其他文字。格式示例：[{"name":"盾构机","description":"大型隧道掘进设备"},{"name":"配电箱","description":"电力配电装置"}]'
                    ]
                ]
            ]
        ],
        'max_tokens' => 1024,
        'temperature' => 0.3,
    ];

    $ch = curl_init(DOUBAO_API_ENDPOINT . '/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . DOUBAO_API_KEY,
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 60,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        throw new Exception('网络请求失败: ' . $curlError);
    }

    if ($httpCode !== 200) {
        $err = json_decode($response, true);
        $msg = $err['error']['message'] ?? $err['message'] ?? '未知错误';
        throw new Exception("豆包 API 调用失败 (HTTP $httpCode): $msg");
    }

    $data = json_decode($response, true);
    $content = $data['choices'][0]['message']['content'] ?? '';

    // 尝试从 markdown 代码块中提取 JSON
    if (preg_match('/```json\s*(.*?)\s*```/s', $content, $m)) {
        $content = $m[1];
    } elseif (preg_match('/```\s*(.*?)\s*```/s', $content, $m)) {
        $content = $m[1];
    }

    $content = trim($content);
    $objects = json_decode($content, true);

    if (!is_array($objects)) {
        // 兜底：返回原始文本
        return [
            'success' => true,
            'objects' => [],
            'raw_text' => $content,
            'parse_error' => '无法解析为 JSON，已返回原始文本',
        ];
    }

    return [
        'success' => true,
        'objects' => $objects,
        'raw_text' => $content,
        'usage' => $data['usage'] ?? [],
    ];
}
