<?php
/**
 * AI 内容检测 - API 处理器
 * 对接腾讯云内容安全 AIGC 检测 API
 *
 * 前端 POST multipart/form-data，type = text|image|audio|video
 * 前端按固定格式解析返回：ai_probability, conclusion, process_time
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/tencent_cloud.php';

// 允许跨域
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => '仅支持 POST 请求']);
    exit;
}

$type = $_POST['type'] ?? '';

try {
    switch ($type) {
        case 'text':
            $result = handle_text_detection();
            break;
        case 'image':
            $result = handle_image_detection();
            break;
        case 'audio':
            $result = handle_audio_detection();
            break;
        case 'video':
            $result = handle_video_detection();
            break;
        default:
            throw new Exception('未知的检测类型: ' . $type, 400);
    }
    echo json_encode($result);
} catch (Exception $e) {
    http_response_code($e->getCode() ?: 500);
    echo json_encode(['error' => $e->getMessage()]);
}

// ============================================================
// 文本检测
// ============================================================
function handle_text_detection() {
    $content = $_POST['content'] ?? '';

    if (empty(trim($content))) {
        throw new Exception(get_error_message('EMPTY_CONTENT'), 400);
    }
    if (mb_strlen($content) < 10) {
        throw new Exception(get_error_message('TEXT_TOO_SHORT'), 400);
    }

    $startTime = microtime(true);
    $bizType = TENCENT_BIZ_TYPE['text'];

    $resp = tc_text_moderation($content, $bizType);
    $processTime = round((microtime(true) - $startTime) * 1000);

    // 解析结果：TMS TextModeration + TEXT_AIGC
    // Response: {Label, Score, Suggestion, DetailResults[]}
    $label = 'uncertain';
    $aiProb = 0;
    $suggestion = 'review';

    $topLabel = $resp['Response']['Label'] ?? '';
    $topScore = intval($resp['Response']['Score'] ?? 0);
    $topSuggestion = strtolower($resp['Response']['Suggestion'] ?? '');

    // DetailResults[] 中找 AIGC 相关标签
    $detailResults = $resp['Response']['DetailResults'] ?? [];
    foreach ($detailResults as $item) {
        $lbl = $item['Label'] ?? '';
        $score = intval($item['Score'] ?? 0);
        if (in_array($lbl, ['AIGC', 'AI', 'Synthetic', 'GeneratedContentRisk'])) {
            $aiProb = max($aiProb, $score);
            $label = 'ai';
            $suggestion = strtolower($item['Suggestion'] ?? ($aiProb > 50 ? 'block' : 'review'));
        }
    }

    // 如果 DetailResults 没有 AIGC 标签，用顶层标签判断
    if ($label !== 'ai') {
        if ($topLabel === 'Normal') {
            $label = 'human';
            $aiProb = 0;
            $suggestion = 'pass';
        } elseif (in_array($topLabel, ['AIGC', 'AI', 'Synthetic', 'GeneratedContentRisk'])) {
            $label = 'ai';
            $aiProb = $topScore;
            $suggestion = $topSuggestion;
        } elseif ($topLabel !== '') {
            $label = 'human';
            $aiProb = 0;
            $suggestion = $topSuggestion;
        }
    }

    $conclusion = map_conclusion($label, $aiProb);

    return [
        'success'          => true,
        'type'            => 'text',
        'ai_probability'  => $aiProb,
        'label'           => $label,
        'suggestion'      => strtoupper($suggestion),
        'conclusion'      => $conclusion,
        'text_length'     => mb_strlen($content),
        'process_time'    => $processTime,
        'raw'             => $resp['Response'] ?? [],
    ];
}

// ============================================================
// 图片检测（同步）
// ============================================================
function handle_image_detection() {
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('文件上传失败', 400);
    }

    $file = $_FILES['file'];
    validate_upload($file, ALLOWED_IMAGE_TYPES, MAX_IMAGE_SIZE, 'image');

    $startTime = microtime(true);
    $bizType = TENCENT_BIZ_TYPE['image'];

    $imageData = file_get_contents($file['tmp_name']);
    $base64Image = base64_encode($imageData);

    $resp = tc_image_moderation($base64Image, $bizType);
    $processTime = round((microtime(true) - $startTime) * 1000);

    // 解析结果：IMS ImageModeration + IMAGE_AIGC
    // Response: {Label, Score, Suggestion, LabelResults[], OcrResults[]}
    // OCR 中可能包含 "AI生成概率 XX%"
    $label = 'uncertain';
    $aiProb = 0;
    $suggestion = 'review';

    $topLabel = $resp['Response']['Label'] ?? '';
    $topScore = intval($resp['Response']['Score'] ?? 0);
    $topSuggestion = $resp['Response']['Suggestion'] ?? '';

    // 优先从 OCR 结果中提取 AI 生成概率（最准确）
    $ocrResults = $resp['Response']['OcrResults'] ?? [];
    foreach ($ocrResults as $ocr) {
        $text = $ocr['Text'] ?? '';
        if (preg_match('/AI生成概率\s*(\d+)%/', $text, $m)) {
            $aiProb = intval($m[1]);
            $label = 'ai';
            $suggestion = $aiProb > 50 ? 'block' : 'review';
            break;
        }
    }

    // 如果 OCR 没有 AI 概率，用顶层标签判断
    if ($aiProb === 0) {
        if ($topLabel === 'Normal') {
            $label = 'human';
            $aiProb = 0;
            $suggestion = 'pass';
        } elseif (in_array($topLabel, ['AIGC', 'AI', 'Synthetic'])) {
            $label = 'ai';
            $aiProb = $topScore;
            $suggestion = strtolower($topSuggestion);
        } elseif ($topLabel !== '') {
            // 其它违规标签（如 Sexy 等），不归类为 AI，但提示有风险
            $label = 'ai';
            $aiProb = min(50, $topScore);
            $suggestion = 'review';
        }
    }

    // LabelResults 详细结果（如果上面没判断出来）
    if ($aiProb === 0) {
        $labelResults = $resp['Response']['LabelResults'] ?? [];
        foreach ($labelResults as $lr) {
            $lbl = $lr['Label'] ?? '';
            $score = intval($lr['Score'] ?? 0);
            if (in_array($lbl, ['AIGC', 'AI', 'Synthetic'])) {
                $aiProb = $score;
                $label = 'ai';
                $suggestion = $aiProb > 50 ? 'block' : 'review';
                break;
            }
        }
    }

    $conclusion = map_conclusion($label, $aiProb);

    return [
        'success'         => true,
        'type'            => 'image',
        'ai_probability'  => $aiProb,
        'label'           => $label,
        'suggestion'      => $suggestion,
        'conclusion'      => $conclusion,
        'file_size'       => $file['size'],
        'file_name'       => $file['name'],
        'process_time'    => $processTime,
        'labels'          => $labelResults,
        'raw'             => $resp['Response'] ?? [],
    ];
}

// ============================================================
// 音频检测（异步）
// ============================================================
function handle_audio_detection() {
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('文件上传失败', 400);
    }

    $file = $_FILES['file'];
    validate_upload($file, ALLOWED_AUDIO_TYPES, MAX_AUDIO_SIZE, 'audio');

    $startTime = microtime(true);
    $bizType = TENCENT_BIZ_TYPE['audio'];

    // 保存临时文件用于生成 URL
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }
    $tmpName = uniqid('audio_', true) . '_' . preg_replace('/[^a-zA-Z0-9.]/', '_', $file['name']);
    $tmpPath = UPLOAD_DIR . $tmpName;
    move_uploaded_file($file['tmp_name'], $tmpPath);

    try {
        // 生成文件可访问 URL（需要自行配置 Web 服务或 COS）
        // 优先使用 FileUrl 模式上传到 COS，本地文件路径作为备选
        // 如果有 PUBLIC_URL_PREFIX 配置，则使用它
        $fileUrl = defined('PUBLIC_URL_PREFIX') ? PUBLIC_URL_PREFIX . '/' . $tmpName : null;

        if (!$fileUrl) {
            // 降级：用本地文件 base64 方式（不推荐，文件过大会超限）
            // 这里直接抛错提醒配置
            throw new Exception('音频检测需要配置 PUBLIC_URL_PREFIX（文件公共访问地址），请在 config.php 中设置');
        }

        $dataId = uniqid('audio_', true);
        $taskResp = tc_create_audio_task($fileUrl, $dataId, $bizType);

        $taskId = $taskResp['Response']['Results'][0]['TaskId'] ?? $taskResp['Response']['JobId'] ?? null;
        if (!$taskId) {
            throw new Exception('创建音频检测任务失败，未获取到 TaskId');
        }

        $task = poll_audio_task($taskId);
        $processTime = round((microtime(true) - $startTime) * 1000);

        // 解析音频结果 — AMS DescribeTaskDetail
        $label = 'uncertain';
        $aiProb = 0;
        $suggestion = 'review';

        // 优先用顶层 Label（AUDIO_AIGC 模式下）
        $topLabel = strtolower($task['Label'] ?? '');
        if ($topLabel === 'normal') {
            $label = 'human';
            $aiProb = 0;
            $suggestion = 'pass';
        } elseif (in_array($topLabel, ['aigc', 'ai'])) {
            $label = 'ai';
            $aiProb = 50;
            $suggestion = 'review';
        }

        // 整体 Labels
        $labels = $task['Labels'] ?? [];
        foreach ($labels as $lbl) {
            $lblName = strtolower($lbl['Label'] ?? '');
            $score = intval($lbl['Score'] ?? 0);
            if ($lblName === 'normal') {
                $label = 'human';
                $aiProb = 0;
                $suggestion = 'pass';
                break;
            } elseif (in_array($lblName, ['aigc', 'ai'])) {
                if ($score > $aiProb) {
                    $aiProb = $score;
                    $label = 'ai';
                    $suggestion = $aiProb > 50 ? 'block' : 'review';
                }
            }
        }

        // 再看 AudioSegments 详细结果
        $audioSegments = $task['AudioSegments'] ?? [];
        foreach ($audioSegments as $seg) {
            $result = $seg['Result'] ?? null;
            if (!$result) continue;
            $segLabel = strtolower($result['Label'] ?? '');
            $segScore = intval($result['Score'] ?? 0);
            if ($segLabel === 'normal') {
                if ($label !== 'ai') { // 不被 AI 结果覆盖
                    $label = 'human';
                    $aiProb = 0;
                    $suggestion = 'pass';
                }
            } elseif (in_array($segLabel, ['aigc', 'ai'])) {
                if ($segScore > $aiProb) {
                    $aiProb = $segScore;
                    $label = 'ai';
                    $suggestion = $aiProb > 50 ? 'block' : 'review';
                }
            }
        }

        $conclusion = map_conclusion($label, $aiProb);

        return [
            'success'         => true,
            'type'            => 'audio',
            'ai_probability'  => $aiProb,
            'label'           => $label,
            'suggestion'      => strtoupper($suggestion),
            'conclusion'      => $conclusion,
            'file_size'       => $file['size'],
            'file_name'       => $file['name'],
            'process_time'    => $processTime,
            'task_id'         => $taskId,
            'audio_detail'    => $audioSegments,
            'raw'             => $task,
        ];

    } finally {
        @unlink($tmpPath); // 清理临时文件
    }
}

// ============================================================
// 视频检测（异步）
// ============================================================
function handle_video_detection() {
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('文件上传失败', 400);
    }

    $file = $_FILES['file'];
    validate_upload($file, ALLOWED_VIDEO_TYPES, MAX_VIDEO_SIZE, 'video');

    $startTime = microtime(true);
    $bizType = TENCENT_BIZ_TYPE['video'];

    // 保存临时文件
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }
    $tmpName = uniqid('video_', true) . '_' . preg_replace('/[^a-zA-Z0-9.]/', '_', $file['name']);
    $tmpPath = UPLOAD_DIR . $tmpName;
    move_uploaded_file($file['tmp_name'], $tmpPath);

    try {
        $fileUrl = defined('PUBLIC_URL_PREFIX') ? PUBLIC_URL_PREFIX . '/' . $tmpName : null;

        if (!$fileUrl) {
            throw new Exception('视频检测需要配置 PUBLIC_URL_PREFIX（文件公共访问地址），请在 config.php 中设置');
        }

        $dataId = uniqid('video_', true);
        $taskResp = tc_create_video_task($fileUrl, $dataId, $bizType);

        $taskId = $taskResp['Response']['Results'][0]['TaskId'] ?? $taskResp['Response']['JobId'] ?? null;
        if (!$taskId) {
            throw new Exception('创建视频检测任务失败，未获取到 TaskId');
        }

        $task = poll_video_task($taskId);
        $processTime = round((microtime(true) - $startTime) * 1000);

        // 解析视频结果 — VM DescribeTaskDetail 返回 Response.Labels/AudioSegments/ImageSegments
        $label = 'uncertain';
        $aiProb = 0;
        $suggestion = 'review';

        // 整体 Labels
        $labels = $task['Labels'] ?? [];
        foreach ($labels as $lbl) {
            $lblName = strtolower($lbl['Label'] ?? '');
            $score = intval($lbl['Score'] ?? 0);
            if ($lblName === 'normal') {
                $label = 'human';
                $aiProb = 0;
                $suggestion = 'pass';
                break;
            } elseif (in_array($lblName, ['aigc', 'ai', 'synthetic'])) {
                if ($score > $aiProb) {
                    $aiProb = $score;
                    $label = 'ai';
                    $suggestion = $aiProb > 50 ? 'block' : 'review';
                }
            }
        }

        // 视频帧图片检测结果
        $imageSegments = $task['ImageSegments'] ?? [];
        foreach ($imageSegments as $frame) {
            $result = $frame['Result'] ?? null;
            if (!$result) continue;
            $frameLabel = strtolower($result['Label'] ?? '');
            $frameScore = intval($result['Score'] ?? 0);
            if ($frameLabel === 'normal') {
                if ($label !== 'ai') {
                    $label = 'human';
                    $aiProb = 0;
                    $suggestion = 'pass';
                }
            } elseif (in_array($frameLabel, ['aigc', 'ai', 'synthetic'])) {
                if ($frameScore > $aiProb) {
                    $aiProb = $frameScore;
                    $label = 'ai';
                    $suggestion = $aiProb > 50 ? 'block' : 'review';
                }
            }
        }

        // 视频音频轨道检测
        $audioSegments = $task['AudioSegments'] ?? [];
        foreach ($audioSegments as $seg) {
            $result = $seg['Result'] ?? null;
            if (!$result) continue;
            $segLabel = strtolower($result['Label'] ?? '');
            $segScore = intval($result['Score'] ?? 0);
            if ($segLabel === 'normal') {
                if ($label !== 'ai') {
                    $label = 'human';
                    $aiProb = 0;
                    $suggestion = 'pass';
                }
            } elseif (in_array($segLabel, ['aigc', 'ai'])) {
                if ($segScore > $aiProb) {
                    $aiProb = $segScore;
                    $label = 'ai';
                    $suggestion = $aiProb > 50 ? 'block' : 'review';
                }
            }
        }

        $conclusion = map_conclusion($label, $aiProb);

        return [
            'success'          => true,
            'type'             => 'video',
            'ai_probability'   => $aiProb,
            'label'            => $label,
            'suggestion'       => strtoupper($suggestion),
            'conclusion'       => $conclusion,
            'file_size'        => $file['size'],
            'file_name'        => $file['name'],
            'process_time'     => $processTime,
            'task_id'          => $taskId,
            'video_detail'     => $imageSegments,
            'audio_detail'     => $audioSegments,
            'raw'              => $task,
        ];

    } finally {
        @unlink($tmpPath);
    }
}

// ============================================================
// 辅助函数
// ============================================================

/**
 * 统一验证上传文件
 */
function validate_upload($file, $allowedTypes, $maxSize, $typeName) {
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowedTypes)) {
        throw new Exception(get_error_message('INVALID_FILE_TYPE'), 400);
    }

    if ($file['size'] > $maxSize) {
        throw new Exception(get_error_message('FILE_TOO_LARGE'), 400);
    }
}

/**
 * 根据 Label 和 AI 概率映射结论
 */
function map_conclusion($label, $aiProb) {
    if ($label === 'human') {
        return 'human';
    }
    if ($aiProb >= 50) {
        return 'ai';
    }
    if ($aiProb > 0) {
        return 'ai';
    }
    return 'human';
}
