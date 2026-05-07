<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI 图片检测 - JOJO帮你检查</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect fill='%23050814' width='100' height='100' rx='20'/><text y='70' x='15' font-size='60'>🖼️</text></svg>">
</head>
<body>
    <div class="bg-grid"></div>
    <div class="bg-glow"></div>

    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="scan-animation">
            <div class="scan-ring"></div>
            <div class="scan-ring"></div>
            <div class="scan-ring"></div>
        </div>
        <p class="loading-text">正在上传并检测<span>.</span><span>.</span><span>.</span></p>
    </div>

    <!-- Navigation -->
    <nav class="navbar">
        <a href="index.php" class="nav-brand">
            <div class="nav-brand-icon">⚡</div>
            <span class="nav-brand-text">JOJO帮你检查</span>
        </a>
        <button class="nav-toggle" aria-label="菜单">☰</button>
        <div class="nav-links">
            <a href="text.php" class="nav-link">
                <span class="nav-link-icon">📝</span>文本检测
            </a>
            <a href="image.php" class="nav-link active">
                <span class="nav-link-icon">🖼️</span>图片检测
            </a>
            <a href="audio.php" class="nav-link">
                <span class="nav-link-icon">🎧</span>音频检测
            </a>
            <a href="video.php" class="nav-link">
                <span class="nav-link-icon">🎬</span>视频检测
            </a>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="main-content">
        <div class="detect-page">
            <div class="page-header">
                <h1 class="page-title">
                    <div class="page-title-icon" style="background:rgba(167,139,250,0.15);">🖼️</div>
                    AI 图片检测
                </h1>
                <p class="page-subtitle">上传图片文件，系统将分析是否为 AI 生成（最大 5MB）</p>
            </div>

            <!-- Upload Zone -->
            <div class="upload-zone" id="uploadZone">
                <span class="upload-icon">⬆️</span>
                <p class="upload-title">拖拽图片到此处或点击上传</p>
                <p class="upload-subtitle">支持 JPG、PNG、WEBP 格式</p>
                <p class="upload-formats">最大文件大小: 5MB</p>
                <input type="file" class="upload-input" id="fileInput" accept="image/jpeg,image/png,image/webp,image/jpg">
            </div>

            <!-- Upload Progress -->
            <div class="upload-progress" id="uploadProgress">
                <div class="progress-bar-container">
                    <div class="progress-bar-fill" id="progressFill"></div>
                </div>
                <p class="progress-text" id="progressText">上传中... 0%</p>
            </div>

            <!-- Preview Area -->
            <div class="preview-area" id="previewArea"></div>

            <!-- Detect Button -->
            <div class="btn-group" style="margin-top:1.5rem;">
                <button type="button" class="btn btn-primary" id="detectBtn" onclick="detectMedia()" disabled>
                    <span>🔍</span> 开始检测
                </button>
                <button type="button" class="btn btn-secondary" onclick="removeFile(); document.getElementById('detectBtn').disabled=true;">
                    <span>↺</span> 重新选择
                </button>
            </div>

            <!-- Result Panel -->
            <div class="result-panel" id="resultPanel"></div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <p>JOJO帮你检查 © 2024-2026</p>
    </footer>

    <script src="assets/js/app.js"></script>
    <script>
        // Override detectMedia to enable button
        const origHandleFile = handleFile;
        handleFile = function(file) {
            origHandleFile(file);
            if (currentFile) {
                document.getElementById('detectBtn').disabled = false;
            }
        };

        removeFile = function() {
            currentFile = null;
            currentFileType = null;
            const previewArea = document.getElementById('previewArea');
            if (previewArea) {
                previewArea.classList.remove('visible');
                previewArea.innerHTML = '';
            }
            const input = document.getElementById('fileInput');
            if (input) input.value = '';
            hideResult();
        };
    </script>
</body>
</html>
