<?php
/**
 * 腾讯云 API 调用核心
 *
 * 支持 TC3-HMAC-SHA256 签名
 * 封装内容安全（AIGC 检测）相关 API
 *
 * API 文档：
 *   图片：https://cloud.tencent.com/document/product/1125/53273
 *   文本：https://cloud.tencent.com/document/product/1124/51860
 *   音频：https://cloud.tencent.com/document/product/1219/53257
 *   视频：https://cloud.tencent.com/document/api/1265/80017
 *
 * SDK 源码验证的正确服务/版本映射：
 *   TextModeration            → cms@2019-03-21
 *   ImageModeration           → cms@2019-03-21
 *   CreateAudioModerationTask → ams@2020-06-08
 *   DescribeTaskDetail (音频) → ams@2020-06-08
 *   CreateVideoModerationTask → vm@2020-12-29
 *   DescribeTaskDetail (视频) → vm@2020-12-29
 */

require_once __DIR__ . '/../config.php';

/**
 * TC3-HMAC-SHA256 签名算法（腾讯云标准签名）
 */
function tc3_sign($secretKey, $method, $path, $timestamp, $payload, $service = 'cms') {

    $httpRequestMethod = strtoupper($method);
    $canonicalUri = '/';
    $canonicalQueryString = '';
    $canonicalHeaders = "content-type:application/json\n" . "host:{$service}.tencentcloudapi.com\n";
    $signedHeaders = 'content-type;host';
    $hashedRequestPayload = hash('sha256', json_encode($payload));
    $canonicalRequest = implode("\n", [
        $httpRequestMethod,
        $canonicalUri,
        $canonicalQueryString,
        $canonicalHeaders,
        $signedHeaders,
        $hashedRequestPayload,
    ]);

    $date = gmdate('Y-m-d', $timestamp);
    $credentialScope = "{$date}/{$service}/tc3_request";
    $hashedCanonicalRequest = hash('sha256', $canonicalRequest);
    $stringToSign = implode("\n", [
        'TC3-HMAC-SHA256',
        $timestamp,
        $credentialScope,
        $hashedCanonicalRequest,
    ]);

    $secretDate = hash_hmac('sha256', $date, "TC3{$secretKey}", true);
    $secretService = hash_hmac('sha256', $service, $secretDate, true);
    $secretSigning = hash_hmac('sha256', 'tc3_request', $secretService, true);
    $signature = hash_hmac('sha256', $stringToSign, $secretSigning);

    return "TC3-HMAC-SHA256 Credential=" . TENCENT_SECRET_ID . "/{$credentialScope}, " .
           "SignedHeaders={$signedHeaders}, Signature={$signature}";
}

/**
 * 通用请求封装
 *
 * @param string $action   API Action 名称
 * @param string $version  API Version
 * @param array  $payload  请求参数
 * @param string $service  服务名（cms / ams / vm）
 * @return array ['response' => array, 'httpCode' => int]
 * @throws Exception
 */
function tencent_cloud_request($action, $version, $payload, $service = 'cms') {
    $secretId = TENCENT_SECRET_ID;
    $secretKey = TENCENT_SECRET_KEY;

    if ($secretId === 'YOUR_SECRET_ID' || $secretKey === 'YOUR_SECRET_KEY') {
        throw new Exception(get_error_message('CREDENTIAL_MISSING'), 500);
    }

    $endpoint = "{$service}.tencentcloudapi.com";
    $timestamp = time();

    $authorization = tc3_sign($secretKey, 'POST', '/', $timestamp, $payload, $service);

    $headers = [
        'Content-Type: application/json',
        'Host: ' . $endpoint,
        'X-TC-Action: ' . $action,
        'X-TC-Version: ' . $version,
        'X-TC-Timestamp: ' . $timestamp,
        'X-TC-Region: ' . TENCENT_REGION,
        'Authorization: ' . $authorization,
    ];

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => "https://{$endpoint}",
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => API_TIMEOUT,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($curlErr) {
        throw new Exception(get_error_message('NETWORK_ERROR'), 500);
    }

    $resp = json_decode($response, true);

    // 腾讯云返回的业务错误
    if (isset($resp['Response']['Error'])) {
        $err = $resp['Response']['Error'];
        throw new Exception($err['Message'] ?? 'API 返回错误', 500);
    }

    if ($httpCode === 403 || $httpCode === 401) {
        throw new Exception(get_error_message('API_AUTH_ERROR'), 500);
    }
    if ($httpCode >= 500) {
        throw new Exception(get_error_message('API_TIMEOUT'), 500);
    }
    if ($httpCode >= 400) {
        throw new Exception($resp['Response']['Error']['Message'] ?? get_error_message('UNKNOWN_ERROR'), $httpCode);
    }

    return $resp;
}

// ============================================================
// 图片同步检测 (ImageModeration) — ims@2020-12-29 + IMAGE_AIGC
// IMS 支持 AIGC 检测，返回 Response{Label, Score, LabelResults[], OcrResults[]}
// OCR 结果中可能包含 "AI生成概率 XX%" 文字
function tc_image_moderation($base64Data, $bizType = null) {
    $payload = [
        'FileContent' => $base64Data,
        'Type'     => 'IMAGE_AIGC',
    ];
    if ($bizType) {
        $payload['BizType'] = $bizType;
    }

    return tencent_cloud_request('ImageModeration', '2020-12-29', $payload, 'ims');
}

// 文本同步检测 (TextModeration) — tms@2020-12-29 + TEXT_AIGC
// TMS 支持 AIGC 检测，返回 Response{Label, Score, Suggestion, DetailResults[]}
// 注意：TMS 的 Content 字段需要 base64 编码
function tc_text_moderation($content, $bizType = null) {
    $payload = [
        'Content' => base64_encode($content),  // TMS 需要 base64
        'Type'    => 'TEXT_AIGC',
    ];
    if ($bizType) {
        $payload['BizType'] = $bizType;
    }

    return tencent_cloud_request('TextModeration', '2020-12-29', $payload, 'tms');
}

// ============================================================
// 音频异步检测 - 创建任务 (CreateAudioModerationTask) — ams@2020-06-08
// ============================================================
function tc_create_audio_task($fileUrl, $dataId, $bizType = null) {
    $payload = [
        'Type'   => 'AUDIO_AIGC',
        'Tasks'  => [
            [
                'DataId' => $dataId,
                'Input' => [
                    'Type' => 'URL',
                    'Url'  => $fileUrl,
                ],
            ]
        ],
    ];
    if (!empty($bizType)) {
        $payload['BizType'] = $bizType;
    }

    return tencent_cloud_request('CreateAudioModerationTask', '2020-06-08', $payload, 'ams');
}

// ============================================================
// 音频异步检测 - 查询任务结果 (DescribeTaskDetail) — ams@2020-06-08
// ============================================================
function tc_describe_audio_task($taskId) {
    $payload = [
        'TaskId' => $taskId,
    ];

    return tencent_cloud_request('DescribeTaskDetail', '2020-06-08', $payload, 'ams');
}

// ============================================================
// 视频异步检测 - 创建任务 (CreateVideoModerationTask) — vm@2020-12-29
// ============================================================
function tc_create_video_task($fileUrl, $dataId, $bizType = null) {
    $payload = [
        'Type'   => 'VIDEO_AIGC',
        'Tasks'  => [
            [
                'DataId' => $dataId,
                'Input'  => [
                    'Type' => 'URL',
                    'Url'  => $fileUrl,
                ],
            ]
        ],
    ];
    if (!empty($bizType)) {
        $payload['BizType'] = $bizType;
    }

    return tencent_cloud_request('CreateVideoModerationTask', '2020-12-29', $payload, 'vm');
}

// ============================================================
// 视频异步检测 - 查询任务结果 (DescribeTaskDetail) — vm@2020-12-29
// ============================================================
function tc_describe_video_task($taskId) {
    $payload = [
        'TaskId' => $taskId,
    ];

    return tencent_cloud_request('DescribeTaskDetail', '2020-12-29', $payload, 'vm');
}

// ============================================================
// 异步任务轮询
// ============================================================

/**
 * 轮询音频任务直到完成
 * ams DescribeTaskDetail 返回：Response（直接），Status = FINISH/PENDING/RUNNING/ERROR/CANCELLED
 */
function poll_audio_task($taskId) {
    for ($i = 0; $i < ASYNC_MAX_RETRIES; $i++) {
        sleep(ASYNC_POLL_INTERVAL);

        $resp = tc_describe_audio_task($taskId);

        // ams DescribeTaskDetail 直接返回 Response（无嵌套 Task）
        $task = $resp['Response'] ?? null;
        if (!$task) {
            continue;
        }

        $status = $task['Status'] ?? '';

        if ($status === 'FINISH') {
            return $task;
        }

        if (in_array($status, ['ERROR', 'CANCELLED'])) {
            throw new Exception('音频检测任务失败: ' . ($task['Error'] ?? $status));
        }

        // 其它状态：PENDING / RUNNING，继续轮询
    }

    throw new Exception(get_error_message('ASYNC_TIMEOUT'));
}

/**
 * 轮询视频任务直到完成
 * vm DescribeTaskDetail 直接返回 Response，Status = FINISH/PENDING/RUNNING/ERROR/CANCELLED
 */
function poll_video_task($taskId) {
    for ($i = 0; $i < ASYNC_MAX_RETRIES; $i++) {
        sleep(ASYNC_POLL_INTERVAL);

        $resp = tc_describe_video_task($taskId);

        $task = $resp['Response'] ?? null;
        if (!$task) {
            continue;
        }

        $status = $task['Status'] ?? '';

        if (in_array($status, ['FINISH', 'ReviewSuccess', 'Block'])) {
            return $task;
        }

        if (in_array($status, ['ERROR', 'CANCELLED'])) {
            throw new Exception('视频检测任务失败: ' . ($task['Error'] ?? $status));
        }
    }

    throw new Exception(get_error_message('ASYNC_TIMEOUT'));
}
