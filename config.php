<?php
/**
 * 腾讯云 AI 内容检测平台 - 配置文件
 *
 * ============================================================
 * ⚠️  配置说明（SecretId/SecretKey 必须填写才能正常调用）
 * ============================================================
 *
 * 获取地址: https://console.cloud.tencent.com/cam/capi
 *
 * 请将下面的占位符替换为真实凭证：
 *   YOUR_SECRET_ID     → SecretId (例: AKIDxxxxxxxxxxxxx)
 *   YOUR_SECRET_KEY    → SecretKey (例: xxxxxxxxxxxxxxxxxx)
 *
 * ❌ 不要将凭证分享给任何人！
 * ❌ 不要将本文件提交到代码仓库！
 */

// ============================================================
// 腾讯云 API 密钥（必填）
// ============================================================
define('TENCENT_SECRET_ID',  'AKID8OVWKvMh4X4b7VzOceS6Yr0gEdtyr7Q2');
define('TENCENT_SECRET_KEY', 'nXAoMsMomnhSH2f9RjtvobGm5NdlhUUM');
define('TENCENT_REGION',     'ap-guangzhou');
define('TENCENT_APP_ID',    '1300843739');

// ============================================================
// AIGC 检测策略 BizType（从腾讯云控制台获取）
// ============================================================
define('TENCENT_BIZ_TYPE', [
    'image'  => 'aigc_image_detect_100012324018',
    'text'   => 'aigc_text_detect_100012324018',
    'audio'  => 'aigc_audio_detect_100012324018',
    'video'  => 'aigc_video_detect_100012324018',
]);

// ============================================================
// 豆包 Vision API（火山引擎）
// ============================================================
// 获取地址: https://console.volcengine.com/ark
// 模型示例: doubao-vision-pro-32k, doubao-1-5-vision-pro-32k
define('DOUBAO_API_KEY',   'ark-480482c0-ea18-47f0-92cd-4dd8a704003e-52a99');   // 替换为你的 API Key
define('DOUBAO_API_ENDPOINT', 'https://ark.cn-beijing.volces.com/api/v3');
define('DOUBAO_API_MODEL', 'doubao-vision-pro-32k');    // 视觉模型

// ============================================================
// CLIP 特征服务（本地 Python 服务）
// ============================================================
define('CLIP_SERVICE_URL', 'http://127.0.0.1:5000');  // Python CLIP 服务地址

// ============================================================
// 物件知识库（SQLite）
// ============================================================
define('ENTITY_DB_PATH', __DIR__ . '/entities.db');

// ============================================================
// 文件上传限制
// ============================================================
define('MAX_IMAGE_SIZE', 5 * 1024 * 1024);   // 5MB - 图片
define('MAX_AUDIO_SIZE', 50 * 1024 * 1024);  // 50MB - 音频
define('MAX_VIDEO_SIZE', 100 * 1024 * 1024); // 100MB - 视频

// ============================================================
// 允许的文件格式
// ============================================================
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp', 'image/jpg']);
define('ALLOWED_AUDIO_TYPES', ['audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/ogg', 'audio/m4a', 'audio/x-m4a']);
define('ALLOWED_VIDEO_TYPES', ['video/mp4', 'video/avi', 'video/quicktime', 'video/x-msvideo', 'video/webm']);

// ============================================================
// 上传目录
// ============================================================
define('UPLOAD_DIR', __DIR__ . '/uploads/');

// ============================================================
// 文件公共访问前缀（音频/视频必需，用于异步API的文件URL）
// ============================================================
// 格式示例：define('PUBLIC_URL_PREFIX', 'https://你的域名/uploads');
// 注意：上传目录必须能通过此 URL 公开访问
// 如果不配置，音频/视频检测会报错
define('PUBLIC_URL_PREFIX', 'https://pk.wanliii.com/ai/uploads');
define('API_TIMEOUT',       30);   // 同步 API 超时（秒）
define('ASYNC_POLL_INTERVAL', 2); // 异步轮询间隔（秒）
define('ASYNC_MAX_RETRIES',   30); // 异步最大轮询次数

// ============================================================
// 错误码映射
// ============================================================
$ERROR_MESSAGES = [
    'INVALID_FILE_TYPE'  => '不支持的文件格式，请上传正确的文件',
    'FILE_TOO_LARGE'     => '文件大小超出限制，请压缩后重试',
    'NETWORK_ERROR'      => '网络连接失败，请检查网络后重试',
    'API_AUTH_ERROR'     => '服务配置错误，请联系管理员（检查 SecretId/SecretKey）',
    'API_TIMEOUT'        => '检测超时，请稍后重试',
    'ASYNC_TIMEOUT'      => '异步检测超时，请稍后重试',
    'EMPTY_CONTENT'      => '请输入检测内容',
    'TEXT_TOO_SHORT'     => '文本内容过短，请输入至少10个字符',
    'CREDENTIAL_MISSING' => '腾讯云凭证未配置，请联系管理员填写 config.php 中的 SecretId 和 SecretKey',
    'UNKNOWN_ERROR'      => '发生未知错误，请稍后重试',
];

/**
 * 获取错误信息
 */
function get_error_message($code) {
    global $ERROR_MESSAGES;
    return $ERROR_MESSAGES[$code] ?? $ERROR_MESSAGES['UNKNOWN_ERROR'];
}
