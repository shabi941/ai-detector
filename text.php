<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI 文本检测 - JOJO帮你检查</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect fill='%23050814' width='100' height='100' rx='20'/><text y='70' x='15' font-size='60'>📝</text></svg>">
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
        <p class="loading-text">正在分析<span>.</span><span>.</span><span>.</span></p>
    </div>

    <!-- Navigation -->
    <nav class="navbar">
        <a href="index.php" class="nav-brand">
            <div class="nav-brand-icon">⚡</div>
            <span class="nav-brand-text">JOJO帮你检查</span>
        </a>
        <button class="nav-toggle" aria-label="菜单">☰</button>
        <div class="nav-links">
            <a href="text.php" class="nav-link active">
                <span class="nav-link-icon">📝</span>文本检测
            </a>
            <a href="image.php" class="nav-link">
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
                    <div class="page-title-icon" style="background:rgba(56,189,248,0.15);">📝</div>
                    AI 文本检测
                </h1>
                <p class="page-subtitle">粘贴或输入文本内容，系统将分析是否为 AI 生成</p>
            </div>

            <!-- Text Input Form -->
            <form id="textDetectForm">
                <div class="text-input-area">
                    <textarea
                        id="textInput"
                        class="text-input"
                        placeholder="请在此粘贴或输入需要检测的文本内容...

例如：
- AI 聊天助手生成的回复
- AI 写作工具创作的文章
- 自动化脚本生成的文案
- 人工撰写的原创内容"
                        rows="10"
                    ></textarea>
                    <div class="text-counter" id="textCounter">0 字符</div>
                </div>

                <div class="btn-group">
                    <button type="submit" class="btn btn-primary" id="detectBtn" disabled>
                        <span>🔍</span> 开始检测
                    </button>
                    <button type="reset" class="btn btn-secondary" onclick="clearTextResult()">
                        <span>↺</span> 重置
                    </button>
                </div>
            </form>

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
        function clearTextResult() {
            const panel = document.getElementById('resultPanel');
            if (panel) panel.classList.remove('visible');
            document.getElementById('textCounter').textContent = '0 字符';
            document.getElementById('detectBtn').disabled = true;
        }
    </script>
</body>
</html>
