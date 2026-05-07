# AI 内容检测平台 - 项目规格文档

## 1. 项目概述

- **项目名称**: AI Content Detector (AI 内容检测平台)
- **项目类型**: PHP Web 应用
- **核心功能**: 集成腾讯云 AI 内容检测 API，提供文本、图片、音频、视频四种 AI 生成内容检测服务
- **目标用户**: 内容创作者、平台运营者、审核人员

## 2. 技术架构

### 后端
- **语言**: PHP 8.0+
- **框架**: 原生 PHP (轻量级，无框架依赖)
- **SDK**: 腾讯云 SDK for PHP (tencentcloud/tencentcloud-sdk-php)
- **认证**: SecretId + SecretKey
- **API 调用**: 使用 cURL 封装 HTTP 请求

### 前端
- **HTML5 + CSS3 + JavaScript**
- **样式**: 自定义 CSS (科技感深色主题)
- **无框架依赖**: 原生 JS，减少复杂性

### 目录结构
```
ai-detector/
├── config.php              # 配置文件 (API 密钥等)
├── index.php               # 首页
├── text.php                # 文本检测页面
├── image.php               # 图片检测页面
├── audio.php               # 音频检测页面
├── video.php               # 视频检测页面
├── api/
│   └── detector.php        # API 处理器
├── assets/
│   ├── css/
│   │   └── style.css       # 全局样式
│   └── js/
│       └── app.js          # 前端逻辑
├── vendor/                 # Composer 依赖
│   └── tencentcloud/
├── uploads/                # 上传文件目录
├── SPEC.md
└── composer.json
```

## 3. 腾讯云 API 集成

### API 端点对应关系

| 检测类型 | 腾讯云服务 | API 端点 | 主要参数 |
|---------|-----------|---------|---------|
| 文本检测 | AIGCLab | aigclab.tencentcloudapi.com | Content (文本内容) |
| 图片检测 | Content Moderation | cms.tencentcloudapi.com | File (图片文件) |
| 音频检测 | Content Moderation | cms.tencentcloudapi.com | File (音频文件) |
| 视频检测 | Content Moderation | cms.tencentcloudapi.com | File (视频文件) |

### 请求流程
1. 用户在前端上传文件或输入文本
2. 前端 JS 将数据 POST 到 `/api/detector.php`
3. PHP 后端使用 SecretId/SecretKey 签名请求
4. 调用腾讯云 API 获取检测结果
5. 返回 JSON 结果到前端渲染

## 4. 页面设计

### 整体风格
- **主题**: 深色科技风 (深蓝/黑底 + 霓虹蓝/紫强调色)
- **风格参考**: 赛博朋克/科技感检测仪表盘
- **字体**: "Noto Sans SC" (中文) + "JetBrains Mono" (数字/代码)

### 首页 (index.php)
- 平台介绍 Hero 区域
- 四个检测模块卡片入口 (文本/图片/音频/视频)
- 每个卡片包含: 图标 + 名称 + 简介 + 进入按钮
- 背景: 动态网格/粒子效果

### 文本检测页 (text.php)
- 大文本输入框 (支持粘贴/输入)
- 检测按钮
- 结果展示区: AI 概率百分比 + 详细分析
- 视觉化进度条展示置信度

### 图片检测页 (image.php)
- 拖拽上传区 (支持点击上传)
- 支持格式: JPG, PNG, WEBP
- 图片预览
- 结果展示: AI 概率 + 局部热力图

### 音频检测页 (audio.php)
- 拖拽上传区
- 支持格式: MP3, WAV, M4A, OGG
- 上传进度条
- 结果展示: AI 概率 + 详细数据

### 视频检测页 (video.php)
- 拖拽上传区
- 支持格式: MP4, AVI, MOV
- 上传进度条
- 结果展示: AI 概率 + 分段分析

### 通用 UI 组件
- **导航栏**: Logo + 四个入口链接 + 当前页面高亮
- **按钮**: 霓虹蓝发光按钮效果
- **卡片**: 毛玻璃效果 (backdrop-filter)
- **加载态**: 扫描动画效果
- **结果展示**: 环形/条形进度图 + 概率数字

## 5. 功能详细规格

### 文本检测
- **输入**: 文本框，最小 10 字符
- **输出**:
  - AI 生成概率 (0-100%)
  - 检测结论 (AI生成/人工创作/不确定)
  - 置信度等级 (高/中/低)
  - 检测耗时

### 图片检测
- **输入**: 图片文件，最大 5MB
- **输出**:
  - AI 生成概率 (0-100%)
  - 检测结论
  - 图片尺寸信息

### 音频检测
- **输入**: 音频文件，最大 50MB
- **输出**:
  - AI 生成概率 (0-100%)
  - 检测结论
  - 音频时长

### 视频检测
- **输入**: 视频文件，最大 100MB
- **输出**:
  - AI 生成概率 (0-100%)
  - 检测结论
  - 视频时长

## 6. 配置项 (config.php)

```php
// 腾讯云 API 密钥
define('TENCENT_SECRET_ID', 'your-secret-id');
define('TENCENT_SECRET_KEY', 'your-secret-key');
define('TENCENT_REGION', 'ap-guangzhou');

// API 超时设置
define('API_TIMEOUT', 30);

// 上传限制
define('MAX_IMAGE_SIZE', 5 * 1024 * 1024);  // 5MB
define('MAX_AUDIO_SIZE', 50 * 1024 * 1024); // 50MB
define('MAX_VIDEO_SIZE', 100 * 1024 * 1024); // 100MB
```

## 7. 错误处理

| 错误类型 | 前端提示 |
|---------|---------|
| 网络错误 | "网络连接失败，请检查网络后重试" |
| API 认证失败 | "服务配置错误，请联系管理员" |
| 文件过大 | "文件大小超出限制，请压缩后重试" |
| 文件格式不支持 | "不支持的文件格式，请上传正确的文件" |
| 检测超时 | "检测超时，请稍后重试" |
| 内容为空 | "请输入检测内容" |

## 8. 安全考虑

- SecretId/SecretKey 仅存在于服务器端，不暴露给前端
- 文件上传使用随机文件名，防止路径遍历
- 上传文件扩展名白名单校验
- 请求频率限制 (可选)
