<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JOJO帮你检查 - 智能识别 AI 生成内容</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect fill='%23050814' width='100' height='100' rx='20'/><text y='70' x='15' font-size='60'>🧠</text></svg>">
</head>
<body>
    <div class="bg-grid"></div>
    <div class="bg-glow"></div>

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
        <!-- Hero Section -->
        <section class="hero">
            <div class="hero-badge">
                <span>✨</span>
                <span>Powered by AIGC 检测引擎</span>
            </div>
            <h1 class="hero-title">
                <span class="hero-title-gradient">智能识别 AI 生成内容</span>
            </h1>
            <p class="hero-description">
                先进的人工智能算法，精准识别文本、图片、音频、视频中的 AI 生成内容，
                助力内容审核与真实性验证。
            </p>
        </section>

        <!-- Cards Section -->
        <section class="cards-section">
            <div class="cards-grid">
                <!-- Text Detection -->
                <a href="text.php" class="detect-card" data-type="text">
                    <div class="card-icon">📝</div>
                    <h2 class="card-title">文本检测</h2>
                    <p class="card-desc">智能分析文本内容，识别由 ChatGPT、Claude 等 AI 模型生成的文字。</p>
                    <div class="card-meta">
                        <span>支持任意长度文本</span>
                        <div class="card-arrow">→</div>
                    </div>
                </a>

                <!-- Image Detection -->
                <a href="image.php" class="detect-card" data-type="image">
                    <div class="card-icon">🖼️</div>
                    <h2 class="card-title">图片检测</h2>
                    <p class="card-desc">精准识别 AI 生成的图片，包括 Midjourney、Stable Diffusion 等作品。</p>
                    <div class="card-meta">
                        <span>支持 JPG/PNG/WEBP</span>
                        <div class="card-arrow">→</div>
                    </div>
                </a>

                <!-- Audio Detection -->
                <a href="audio.php" class="detect-card" data-type="audio">
                    <div class="card-icon">🎧</div>
                    <h2 class="card-title">音频检测</h2>
                    <p class="card-desc">检测 AI 合成的语音和音乐，判断音频是否由真人录制。</p>
                    <div class="card-meta">
                        <span>支持 MP3/WAV/M4A</span>
                        <div class="card-arrow">→</div>
                    </div>
                </a>

                <!-- Video Detection -->
                <a href="video.php" class="detect-card" data-type="video">
                    <div class="card-icon">🎬</div>
                    <h2 class="card-title">视频检测</h2>
                    <p class="card-desc">识别 AI 生成的视频内容，包括数字人换脸和 AI 合成视频。</p>
                    <div class="card-meta">
                        <span>支持 MP4/AVI/MOV</span>
                        <div class="card-arrow">→</div>
                    </div>
                </a>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <p>JOJO帮你检查 © 2024-2026</p>
    </footer>

    <script src="assets/js/app.js"></script>
</body>
</html>
