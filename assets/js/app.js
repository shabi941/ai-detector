/**
 * AI 内容检测平台 - 前端逻辑
 */

// ============================================================
// 全局状态
// ============================================================
let currentFile = null;
let currentFileType = null;

// ============================================================
// Toast 通知系统
// ============================================================
function showToast(message, type = 'error') {
    const container = document.querySelector('.toast-container') || createToastContainer();
    const icon = type === 'error' ? '✕' : '✓';
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `<span class="toast-icon">${icon}</span><span>${message}</span>`;
    container.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
}

function createToastContainer() {
    const container = document.createElement('div');
    container.className = 'toast-container';
    document.body.appendChild(container);
    return container;
}

// ============================================================
// 加载状态
// ============================================================
function showLoading(text = '正在分析') {
    const overlay = document.getElementById('loadingOverlay');
    if (overlay) {
        const textEl = overlay.querySelector('.loading-text');
        if (textEl) textEl.innerHTML = `${text}<span>.</span><span>.</span><span>.</span>`;
        overlay.classList.add('visible');
    }
}

function hideLoading() {
    const overlay = document.getElementById('loadingOverlay');
    if (overlay) overlay.classList.remove('visible');
}

// ============================================================
// 导航菜单切换
// ============================================================
function initNav() {
    const toggle = document.querySelector('.nav-toggle');
    const links = document.querySelector('.nav-links');
    if (toggle && links) {
        toggle.addEventListener('click', () => {
            links.classList.toggle('open');
        });
    }
}

// ============================================================
// 文件上传处理
// ============================================================
function initUpload() {
    const zone = document.querySelector('.upload-zone');
    const input = document.querySelector('.upload-input');
    if (!zone || !input) return;

    // 点击上传
    zone.addEventListener('click', () => input.click());

    // 拖拽上传
    zone.addEventListener('dragover', (e) => {
        e.preventDefault();
        zone.classList.add('drag-over');
    });

    zone.addEventListener('dragleave', () => {
        zone.classList.remove('drag-over');
    });

    zone.addEventListener('drop', (e) => {
        e.preventDefault();
        zone.classList.remove('drag-over');
        const files = e.dataTransfer.files;
        if (files.length > 0) handleFile(files[0]);
    });

    // 文件选择
    input.addEventListener('change', () => {
        if (input.files.length > 0) handleFile(input.files[0]);
    });
}

function handleFile(file) {
    const type = file.type;
    let allowed = false;

    const imageTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg'];
    const audioTypes = ['audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/ogg', 'audio/m4a', 'audio/x-m4a', 'audio/x-wav'];
    const videoTypes = ['video/mp4', 'video/avi', 'video/quicktime', 'video/x-msvideo', 'video/webm'];

    if (imageTypes.includes(type)) {
        allowed = true;
        currentFileType = 'image';
    } else if (audioTypes.includes(type)) {
        allowed = true;
        currentFileType = 'audio';
    } else if (videoTypes.includes(type)) {
        allowed = true;
        currentFileType = 'video';
    }

    if (!allowed) {
        showToast('不支持的文件格式，请上传正确的文件');
        return;
    }

    // 大小检查
    const maxSizes = {
        image: 5 * 1024 * 1024,
        audio: 50 * 1024 * 1024,
        video: 100 * 1024 * 1024
    };
    if (file.size > maxSizes[currentFileType]) {
        const maxMB = maxSizes[currentFileType] / 1024 / 1024;
        showToast(`文件大小超出限制，最大支持 ${maxMB}MB`);
        return;
    }

    currentFile = file;
    showPreview(file);
}

function showPreview(file) {
    const previewArea = document.querySelector('.preview-area');
    if (!previewArea) return;

    const type = file.type;
    previewArea.classList.add('visible');

    if (type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = (e) => {
            previewArea.innerHTML = `
                <img src="${e.target.result}" alt="预览">
                <button class="preview-remove" onclick="removeFile()">✕</button>
                <div class="preview-info">
                    <span>📷 ${file.name}</span>
                    <span>${formatFileSize(file.size)}</span>
                    <span>${e.target.result.width || 0}×${e.target.result.height || 0}</span>
                </div>
            `;
        };
        reader.readAsDataURL(file);
    } else if (type.startsWith('audio/')) {
        const url = URL.createObjectURL(file);
        previewArea.innerHTML = `
            <div style="padding:2rem; text-align:center; background:var(--bg-secondary);">
                <div style="font-size:3rem; margin-bottom:1rem;">🎵</div>
                <audio controls style="width:100%; max-width:400px;">
                    <source src="${url}" type="${type}">
                </audio>
            </div>
            <button class="preview-remove" onclick="removeFile()">✕</button>
            <div class="preview-info">
                <span>🎧 ${file.name}</span>
                <span>${formatFileSize(file.size)}</span>
            </div>
        `;
    } else if (type.startsWith('video/')) {
        const url = URL.createObjectURL(file);
        previewArea.innerHTML = `
            <video controls>
                <source src="${url}" type="${type}">
            </video>
            <button class="preview-remove" onclick="removeFile()">✕</button>
            <div class="preview-info">
                <span>🎬 ${file.name}</span>
                <span>${formatFileSize(file.size)}</span>
            </div>
        `;
    }
}

function removeFile() {
    currentFile = null;
    currentFileType = null;
    const previewArea = document.querySelector('.preview-area');
    if (previewArea) {
        previewArea.classList.remove('visible');
        previewArea.innerHTML = '';
    }
    const input = document.querySelector('.upload-input');
    if (input) input.value = '';
    hideResult();
}

// ============================================================
// 文件大小格式化
// ============================================================
function formatFileSize(bytes) {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / 1024 / 1024).toFixed(1) + ' MB';
}

// ============================================================
// 文本检测
// ============================================================
function initTextDetect() {
    const form = document.getElementById('textDetectForm');
    if (!form) return;

    const textInput = document.getElementById('textInput');
    const counter = document.getElementById('textCounter');
    const detectBtn = document.getElementById('detectBtn');

    if (textInput && counter) {
        textInput.addEventListener('input', () => {
            const len = textInput.value.length;
            counter.textContent = `${len} 字符`;
            detectBtn.disabled = len < 10;
        });
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const content = textInput.value.trim();

        if (content.length < 10) {
            showToast('文本内容过短，请输入至少10个字符');
            return;
        }

        await detectText(content);
    });
}

async function detectText(content) {
    showLoading('正在检测文本');
    hideResult();

    try {
        const formData = new FormData();
        formData.append('type', 'text');
        formData.append('content', content);

        const response = await fetch('api/detector.php', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();
        if (!response.ok) throw new Error(data.error || '检测失败');

        showTextResult(data);
    } catch (err) {
        showToast(err.message);
    } finally {
        hideLoading();
    }
}

// ============================================================
// 媒体文件检测
// ============================================================
async function detectMedia() {
    if (!currentFile) {
        showToast('请先上传文件');
        return;
    }

    showLoading('正在上传并检测');
    hideResult();

    try {
        const formData = new FormData();
        formData.append('type', currentFileType);
        formData.append('file', currentFile);

        const response = await fetch('api/detector.php', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();
        if (!response.ok) throw new Error(data.error || '检测失败');

        showMediaResult(data, currentFile);
    } catch (err) {
        showToast(err.message);
    } finally {
        hideLoading();
    }
}

// ============================================================
// 结果展示
// ============================================================
function hideResult() {
    const panel = document.querySelector('.result-panel');
    if (panel) panel.classList.remove('visible');
}

function showTextResult(data) {
    const panel = document.querySelector('.result-panel');
    if (!panel) return;

    const prob = data.ai_probability || data.probability || 0;
    const conclusion = getConclusion(data.conclusion || data.label, prob);

    panel.innerHTML = generateResultHTML(prob, conclusion, {
        '检测类型': '文本内容',
        '文本长度': `${data.text_length || 0} 字符`,
        '检测耗时': `${data.process_time || 0}ms`,
        '检测模型': 'AIGC-Lab'
    });

    panel.classList.add('visible');
}

function showMediaResult(data, file) {
    const panel = document.querySelector('.result-panel');
    if (!panel) return;

    const prob = data.ai_probability || data.probability || 0;
    const conclusion = getConclusion(data.conclusion || data.label, prob);

    const typeLabels = { image: '图片', audio: '音频', video: '视频' };
    const extras = {
        '检测类型': typeLabels[currentFileType] || '媒体',
        '文件大小': formatFileSize(file.size),
        '检测耗时': `${data.process_time || 0}ms`,
        '检测模型': 'AIGC 检测服务'
    };

    panel.innerHTML = generateResultHTML(prob, conclusion, extras);
    panel.classList.add('visible');
}

function getConclusion(label, probability) {
    const p = probability / 100;
    if (label === 'ai' || p >= 0.5) return { text: 'AI 生成', class: 'ai' };
    if (label === 'human' || p < 0.5) return { text: '人工创作', class: 'human' };
    return { text: '人工创作', class: 'human' };
}

function generateResultHTML(probability, conclusion, infoItems) {
    const infoHTML = Object.entries(infoItems).map(([label, value]) => `
        <div class="result-info-item">
            <div class="result-info-label">${label}</div>
            <div class="result-info-value">${value}</div>
        </div>
    `).join('');

    const labelClass = conclusion.class;

    return `
        <div class="result-header">
            <span class="result-title">检测结果</span>
            <span class="result-badge ${labelClass}">${conclusion.text}</span>
        </div>
        <div class="score-section" style="justify-content:center;">
            <div class="score-label-main ${labelClass}" style="font-size:2rem; text-align:center;">${conclusion.text}</div>
        </div>
        <div class="result-info-grid">
            ${infoHTML}
        </div>
    `;
}

function animateScoreRing(targetPercent) {
    const percentEl = document.getElementById('scorePercent');
    const ringEl = document.querySelector('.score-ring-fill');
    if (!percentEl || !ringEl) return;

    // Circumference = 2 * PI * r = 2 * 3.14159 * 52 ≈ 326.7
    const circumference = 2 * Math.PI * 52;
    const offset = circumference - (targetPercent / 100) * circumference;

    ringEl.style.strokeDasharray = circumference;
    ringEl.style.strokeDashoffset = circumference;

    setTimeout(() => {
        ringEl.style.strokeDashoffset = offset;
        animateNumber(percentEl, 0, targetPercent, 1500);
    }, 100);
}

function animateScoreBars(aiProb) {
    const bars = document.querySelectorAll('.score-bar-fill');
    if (bars.length < 2) return;

    setTimeout(() => {
        bars[0].style.width = `${aiProb}%`;
        bars[1].style.width = `${100 - aiProb}%`;
    }, 300);
}

function animateNumber(el, start, end, duration) {
    const startTime = performance.now();
    function update(currentTime) {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3);
        el.textContent = Math.round(start + (end - start) * eased) + '%';
        if (progress < 1) requestAnimationFrame(update);
    }
    requestAnimationFrame(update);
}

// ============================================================
// 初始化
// ============================================================
document.addEventListener('DOMContentLoaded', () => {
    initNav();
    initUpload();
    initTextDetect();
});
