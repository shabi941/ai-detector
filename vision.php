<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>物件识别与命名 - JOJO帮你检查</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect fill='%23050814' width='100' height='100' rx='20'/><text y='70' x='15' font-size='60'>🔍</text></svg>">
    <style>
        /* 物件识别页面专属样式 */
        .vision-hero {
            text-align: center;
            padding: 3rem 2rem 1rem;
            max-width: 700px;
            margin: 0 auto;
        }
        .vision-hero h1 {
            font-size: 2rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--text-primary), var(--accent-cyan));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.75rem;
        }
        .vision-hero p {
            color: var(--text-secondary);
            font-size: 1rem;
            line-height: 1.6;
        }
        .vision-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 2rem;
        }
        /* 物件卡片 */
        .entity-grid {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            margin-top: 1.5rem;
        }
        .entity-card {
            background: var(--bg-card);
            border: 1px solid var(--border-default);
            border-radius: var(--radius-xl);
            padding: 1.25rem 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            transition: border-color 0.3s ease;
            animation: slide-up 0.3s ease;
        }
        .entity-card.matched {
            border-color: rgba(16, 185, 129, 0.4);
        }
        .entity-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }
        .entity-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.2rem 0.65rem;
            border-radius: 100px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .entity-badge.ai-recall {
            background: rgba(16, 185, 129, 0.15);
            color: var(--accent-green);
            border: 1px solid rgba(16, 185, 129, 0.3);
        }
        .entity-badge.new-item {
            background: rgba(245, 158, 11, 0.15);
            color: var(--accent-orange);
            border: 1px solid rgba(245, 158, 11, 0.3);
        }
        .entity-category {
            font-size: 1.05rem;
            font-weight: 600;
            color: var(--text-secondary);
        }
        .entity-row {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        .entity-label {
            font-size: 0.8rem;
            color: var(--text-muted);
            white-space: nowrap;
            min-width: 60px;
        }
        .entity-name-display {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--accent-cyan);
            font-family: var(--font-mono);
        }
        .entity-input {
            flex: 1;
            min-width: 160px;
            padding: 0.5rem 0.875rem;
            background: var(--bg-input);
            border: 1px solid var(--border-default);
            border-radius: var(--radius-md);
            color: var(--text-primary);
            font-family: var(--font-sans);
            font-size: 1rem;
            transition: border-color 0.2s ease;
        }
        .entity-input:focus {
            outline: none;
            border-color: var(--accent-cyan);
            box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.1);
        }
        .entity-input::placeholder {
            color: var(--text-muted);
        }
        /* 图片预览区 */
        .vision-preview {
            border: 1px solid var(--border-default);
            border-radius: var(--radius-lg);
            overflow: hidden;
            margin-top: 1.5rem;
            position: relative;
        }
        .vision-preview img {
            width: 100%;
            max-height: 420px;
            object-fit: contain;
            background: #000;
            display: block;
        }
        .vision-preview-remove {
            position: absolute;
            top: 0.75rem;
            right: 0.75rem;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: rgba(0,0,0,0.7);
            border: 1px solid rgba(255,255,255,0.2);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 0.875rem;
        }
        .vision-preview-remove:hover { background: rgba(239,68,68,0.8); }
        /* 按钮组 */
        .vision-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 1.5rem;
            flex-wrap: wrap;
        }
        /* 知识库面板 */
        .kb-panel {
            margin-top: 3rem;
            background: var(--bg-card);
            border: 1px solid var(--border-default);
            border-radius: var(--radius-xl);
            padding: 1.5rem;
        }
        .kb-panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1rem;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .kb-panel-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--text-primary);
        }
        .kb-count {
            font-size: 0.8rem;
            color: var(--text-muted);
        }
        .kb-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.875rem;
        }
        .kb-table th {
            text-align: left;
            padding: 0.5rem 0.75rem;
            color: var(--text-muted);
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-bottom: 1px solid var(--border-default);
        }
        .kb-table td {
            padding: 0.6rem 0.75rem;
            color: var(--text-secondary);
            border-bottom: 1px solid rgba(255,255,255,0.03);
        }
        .kb-table tr:last-child td { border-bottom: none; }
        .kb-table .cat-col { color: var(--text-primary); font-weight: 500; }
        .kb-table .name-col { color: var(--accent-cyan); font-family: var(--font-mono); }
        .kb-delete-btn {
            background: none;
            border: none;
            color: var(--accent-red);
            cursor: pointer;
            font-size: 0.8rem;
            opacity: 0.6;
            transition: opacity 0.2s;
            padding: 0.25rem;
        }
        .kb-delete-btn:hover { opacity: 1; }
        /* 加载动画 */
        .vision-loading {
            text-align: center;
            padding: 2rem;
            color: var(--text-secondary);
        }
        .vision-loading .spinner {
            width: 36px;
            height: 36px;
            border: 2px solid var(--border-default);
            border-top-color: var(--accent-cyan);
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            margin: 0 auto 0.75rem;
        }
        /* 空状态 */
        .vision-empty {
            text-align: center;
            padding: 3rem 2rem;
            color: var(--text-muted);
        }
        .vision-empty-icon {
            font-size: 3rem;
            margin-bottom: 0.75rem;
            opacity: 0.4;
        }
        .step-indicator {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-bottom: 2rem;
            font-size: 0.85rem;
            color: var(--text-muted);
        }
        .step-num {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: var(--bg-card);
            border: 1px solid var(--border-default);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: 700;
        }
        .step-num.active {
            background: rgba(56, 189, 248, 0.2);
            border-color: var(--accent-cyan);
            color: var(--accent-cyan);
        }
        .step-num.done {
            background: rgba(16, 185, 129, 0.2);
            border-color: var(--accent-green);
            color: var(--accent-green);
        }
        .step-label { margin-left: 0.35rem; }
    </style>
</head>
<body>
    <div class="bg-grid"></div>
    <div class="bg-glow"></div>

    <!-- 加载遮罩 -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="scan-animation">
            <div class="scan-ring"></div>
            <div class="scan-ring"></div>
            <div class="scan-ring"></div>
        </div>
        <p class="loading-text" id="loadingText">正在识别物件<span>.</span><span>.</span><span>.</span></p>
    </div>

    <!-- Toast 容器 -->
    <div class="toast-container" id="toastContainer"></div>

    <!-- Navigation -->
    <nav class="navbar">
        <a href="index.php" class="nav-brand">
            <div class="nav-brand-icon">⚡</div>
            <span class="nav-brand-text">JOJO帮你检查</span>
        </a>
        <button class="nav-toggle" aria-label="菜单">☰</button>
        <div class="nav-links">
            <a href="text.php" class="nav-link"><span class="nav-link-icon">📝</span>文本检测</a>
            <a href="image.php" class="nav-link"><span class="nav-link-icon">🖼️</span>图片检测</a>
            <a href="vision.php" class="nav-link active"><span class="nav-link-icon">🔍</span>物件识别</a>
        </div>
    </nav>

    <!-- Main -->
    <main class="main-content">
        <div class="vision-container">

            <!-- 页面标题 -->
            <div class="vision-hero">
                <h1>🔍 物件识别与命名</h1>
                <p>上传现场图片，AI 识别设备后，<br>给它们起个名字，下次自动认出来。</p>
            </div>

            <!-- 步骤指示 -->
            <div class="step-indicator" id="stepIndicator">
                <div class="step-num active" id="step1">1</div>
                <span class="step-label">上传图片</span>
                <span style="color:var(--border-hover);">→</span>
                <div class="step-num" id="step2">2</div>
                <span class="step-label">识别 + 命名</span>
                <span style="color:var(--border-hover);">→</span>
                <div class="step-num" id="step3">3</div>
                <span class="step-label">保存</span>
            </div>

            <!-- 上传区 -->
            <div class="upload-zone" id="uploadZone">
                <span class="upload-icon">⬆️</span>
                <p class="upload-title">拖拽图片到此处或点击上传</p>
                <p class="upload-subtitle">支持 JPG、PNG、WEBP 格式</p>
                <p class="upload-formats">最大文件大小: 5MB</p>
                <input type="file" class="upload-input" id="fileInput" accept="image/jpeg,image/png,image/webp,image/jpg">
            </div>

            <!-- 图片预览 -->
            <div class="vision-preview" id="visionPreview" style="display:none;">
                <img id="previewImg" src="" alt="预览">
                <button class="vision-preview-remove" onclick="clearImage()">✕</button>
            </div>

            <!-- 识别按钮 -->
            <div class="vision-actions" id="detectActions" style="display:none;">
                <button class="btn btn-primary" onclick="runDetection()">
                    <span>🔍</span> 识别物件
                </button>
                <button class="btn btn-secondary" onclick="clearImage()">
                    <span>↺</span> 重新选择
                </button>
            </div>

            <!-- 识别结果区域 -->
            <div id="resultArea"></div>

            <!-- 保存按钮 -->
            <div class="vision-actions" id="saveActions" style="display:none;">
                <button class="btn btn-primary" onclick="saveEntities()">
                    <span>💾</span> 保存到知识库
                </button>
            </div>

            <!-- 知识库面板 -->
            <div class="kb-panel" id="kbPanel">
                <div class="kb-panel-header">
                    <span class="kb-panel-title">📦 已命名的物件</span>
                    <span class="kb-count" id="kbCount"></span>
                </div>
                <div id="kbTableWrap">
                    <div class="vision-loading"><div class="spinner"></div>加载中...</div>
                </div>
            </div>

        </div>
    </main>

    <footer class="footer">
        <p>JOJO帮你检查 © 2024-2026</p>
    </footer>

    <script>
    // ============================================================
    // 全局状态
    // ============================================================
    let currentFile = null;
    let detectedObjects = [];    // [{name, description, matched, custom_name, entity_id}]
    let savedCount = 0;

    // ============================================================
    // Toast
    // ============================================================
    function showToast(message, type = 'error') {
        const container = document.getElementById('toastContainer');
        const icon = type === 'success' ? '✓' : '✕';
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.innerHTML = `<span class="toast-icon">${icon}</span><span>${message}</span>`;
        container.appendChild(toast);
        setTimeout(() => toast.remove(), 3500);
    }

    // ============================================================
    // 加载状态
    // ============================================================
    function showLoading(text = '正在处理') {
        const overlay = document.getElementById('loadingOverlay');
        const textEl = document.getElementById('loadingText');
        if (textEl) textEl.innerHTML = `${text}<span>.</span><span>.</span><span>.</span>`;
        if (overlay) overlay.classList.add('visible');
    }
    function hideLoading() {
        const overlay = document.getElementById('loadingOverlay');
        if (overlay) overlay.classList.remove('visible');
    }

    // ============================================================
    // 步骤指示器
    // ============================================================
    function setStep(n) {
        for (let i = 1; i <= 3; i++) {
            const el = document.getElementById('step' + i);
            if (!el) continue;
            el.className = 'step-num';
            if (i < n) el.classList.add('done');
            else if (i === n) el.classList.add('active');
        }
    }

    // ============================================================
    // 文件上传
    // ============================================================
    document.addEventListener('DOMContentLoaded', () => {
        initNav();
        initUpload();
        loadKnowledgeBase();
    });

    function initNav() {
        const toggle = document.querySelector('.nav-toggle');
        const links = document.querySelector('.nav-links');
        if (toggle && links) {
            toggle.addEventListener('click', () => links.classList.toggle('open'));
        }
    }

    function initUpload() {
        const zone = document.getElementById('uploadZone');
        const input = document.getElementById('fileInput');
        if (!zone || !input) return;

        zone.addEventListener('click', () => input.click());
        zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('drag-over'); });
        zone.addEventListener('dragleave', () => zone.classList.remove('drag-over'));
        zone.addEventListener('drop', e => {
            e.preventDefault();
            zone.classList.remove('drag-over');
            if (e.dataTransfer.files[0]) handleFile(e.dataTransfer.files[0]);
        });
        input.addEventListener('change', () => { if (input.files[0]) handleFile(input.files[0]); });
    }

    function handleFile(file) {
        const allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg'];
        if (!allowed.includes(file.type)) {
            showToast('不支持的图片格式');
            return;
        }
        if (file.size > 5 * 1024 * 1024) {
            showToast('图片大小不能超过 5MB');
            return;
        }
        currentFile = file;

        // 显示预览
        const reader = new FileReader();
        reader.onload = e => {
            document.getElementById('previewImg').src = e.target.result;
            document.getElementById('visionPreview').style.display = 'block';
            document.getElementById('uploadZone').style.display = 'none';
            document.getElementById('detectActions').style.display = 'flex';
            document.getElementById('resultArea').innerHTML = '';
            document.getElementById('saveActions').style.display = 'none';
        };
        reader.readAsDataURL(file);
    }

    function clearImage() {
        currentFile = null;
        detectedObjects = [];
        document.getElementById('visionPreview').style.display = 'none';
        document.getElementById('uploadZone').style.display = 'block';
        document.getElementById('detectActions').style.display = 'none';
        document.getElementById('resultArea').innerHTML = '';
        document.getElementById('saveActions').style.display = 'none';
        document.getElementById('fileInput').value = '';
        setStep(1);
    }

    // ============================================================
    // 核心流程
    // ============================================================
    async function runDetection() {
        if (!currentFile) return;
        showLoading('正在识别物件');
        setStep(2);

        try {
            // Step 1: 调用豆包 Vision API 识别物件
            const formData = new FormData();
            formData.append('image', currentFile);

            const resp = await fetch('api/vision.php', { method: 'POST', body: formData });
            const data = await resp.json();

            if (!resp.ok || !data.success) {
                throw new Error(data.error || '识别失败');
            }

            if (!data.objects || data.objects.length === 0) {
                throw new Error('未识别到任何物件，请换一张更清晰的图片试试');
            }

            // Step 2: 查询知识库，匹配已命名的物件
            const categories = data.objects.map(o => o.name);
            const matchResp = await fetch('api/entity.php', {
                method: 'POST',
                body: new URLSearchParams({ action: 'match', categories: JSON.stringify(categories) })
            });
            const matchData = await matchResp.json();

            // 合并结果
            detectedObjects = data.objects.map((obj, i) => {
                const match = matchData.matches
                    ? matchData.matches.find(m => m.category === obj.name)
                    : null;

                return {
                    name: obj.name,
                    description: obj.description || '',
                    matched: match ? match.matched : false,
                    custom_name: match && match.matched ? match.custom_name : '',
                    entity_id: match && match.matched ? match.entity_id : null,
                };
            });

            renderResults();
            document.getElementById('saveActions').style.display = 'flex';
            setStep(3);

        } catch (err) {
            showToast(err.message);
            setStep(1);
        } finally {
            hideLoading();
        }
    }

    // ============================================================
    // 渲染识别结果
    // ============================================================
    function renderResults() {
        const area = document.getElementById('resultArea');
        if (!detectedObjects.length) {
            area.innerHTML = '<div class="vision-empty"><div class="vision-empty-icon">🤔</div><p>未识别到物件</p></div>';
            return;
        }

        area.innerHTML = `
            <div style="margin-top:1.5rem;">
                <div style="font-size:1rem;font-weight:600;color:var(--text-primary);margin-bottom:0.75rem;">
                    识别到 ${detectedObjects.length} 个物件，请确认或修改命名
                </div>
                <div class="entity-grid">
                    ${detectedObjects.map((obj, i) => `
                    <div class="entity-card ${obj.matched ? 'matched' : ''}">
                        <div class="entity-card-header">
                            <span class="entity-category">${obj.name}</span>
                            <span class="entity-badge ${obj.matched ? 'ai-recall' : 'new-item'}">
                                ${obj.matched ? '✓ 已知物件' : '🆕 新物件'}
                            </span>
                        </div>
                        ${obj.description ? `<div style="font-size:0.8rem;color:var(--text-muted);margin-bottom:0.25rem;">${obj.description}</div>` : ''}
                        <div class="entity-row">
                            <span class="entity-label">客户命名</span>
                            ${obj.matched
                                ? `<span class="entity-name-display">${escHtml(obj.custom_name)}</span>`
                                : `<input class="entity-input" type="text" id="entity_${i}"
                                    placeholder="请输入客户自定义名称，如：三号盾构机"
                                    value="">`
                            }
                        </div>
                    </div>
                    `).join('')}
                </div>
            </div>
        `;
    }

    // ============================================================
    // 保存到知识库
    // ============================================================
    async function saveEntities() {
        let toSave = 0;
        let saved = 0;
        let skipped = 0;

        for (let i = 0; i < detectedObjects.length; i++) {
            const obj = detectedObjects[i];
            let customName = '';

            // 已匹配的直接保存；新物件从输入框取值
            if (obj.matched) {
                customName = obj.custom_name;
            } else {
                const input = document.getElementById('entity_' + i);
                customName = input ? input.value.trim() : '';
            }

            if (!customName) {
                skipped++;
                continue;
            }

            toSave++;
            const resp = await fetch('api/entity.php', {
                method: 'POST',
                body: new URLSearchParams({
                    action: 'save',
                    category: obj.name,
                    custom_name: customName,
                    description: obj.description || '',
                })
            });
            const data = await resp.json();
            if (data.success) saved++;
        }

        if (saved > 0) {
            showToast(`已保存 ${saved} 个物件到知识库`, 'success');
            loadKnowledgeBase();
            // 更新本地状态
            detectedObjects.forEach((obj, i) => {
                if (!obj.matched) {
                    const input = document.getElementById('entity_' + i);
                    if (input && input.value.trim()) {
                        obj.custom_name = input.value.trim();
                        obj.matched = true;
                    }
                }
            });
            renderResults();
            document.getElementById('saveActions').style.display = 'none';
        } else if (skipped > 0) {
            showToast(`有 ${skipped} 个物件未填写命名，已跳过`);
        } else {
            showToast('没有需要保存的物件');
        }
    }

    // ============================================================
    // 知识库
    // ============================================================
    async function loadKnowledgeBase() {
        const wrap = document.getElementById('kbTableWrap');
        const countEl = document.getElementById('kbCount');

        try {
            const resp = await fetch('api/entity.php', {
                method: 'POST',
                body: new URLSearchParams({ action: 'list' })
            });
            const data = await resp.json();

            if (!data.success || !data.entities || data.entities.length === 0) {
                wrap.innerHTML = '<div class="vision-empty"><div class="vision-empty-icon">📦</div><p>知识库为空，上传图片开始识别吧</p></div>';
                if (countEl) countEl.textContent = '暂无记录';
                return;
            }

            if (countEl) countEl.textContent = `共 ${data.count} 条记录`;

            wrap.innerHTML = `
                <table class="kb-table">
                    <thead>
                        <tr>
                            <th>原始类别</th>
                            <th>客户命名</th>
                            <th>描述</th>
                            <th>更新时间</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        ${data.entities.map(e => `
                        <tr>
                            <td class="cat-col">${escHtml(e.category)}</td>
                            <td class="name-col">${escHtml(e.custom_name)}</td>
                            <td>${escHtml(e.description || '—')}</td>
                            <td>${formatDate(e.updated_at)}</td>
                            <td>
                                <button class="kb-delete-btn" onclick="deleteEntity('${e.id}')" title="删除">🗑</button>
                            </td>
                        </tr>
                        `).join('')}
                    </tbody>
                </table>
            `;
        } catch (err) {
            wrap.innerHTML = '<div style="color:var(--accent-red);font-size:0.85rem;padding:1rem;">加载知识库失败</div>';
        }
    }

    async function deleteEntity(id) {
        if (!confirm('确定删除这条记录？')) return;
        try {
            const resp = await fetch('api/entity.php', {
                method: 'POST',
                body: new URLSearchParams({ action: 'delete', entity_id: id })
            });
            const data = await resp.json();
            if (data.success) {
                showToast('已删除', 'success');
                loadKnowledgeBase();
            } else {
                showToast(data.error || '删除失败');
            }
        } catch {
            showToast('删除失败');
        }
    }

    // ============================================================
    // 工具函数
    // ============================================================
    function escHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function formatDate(iso) {
        try {
            const d = new Date(iso);
            return `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
        } catch { return iso; }
    }
    </script>
</body>
</html>
