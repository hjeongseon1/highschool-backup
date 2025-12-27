// admin-script.js - 관리자 페이지 JavaScript (Integration)
let categoryCounter = 0;
let currentPath = '/';
let selectedFolder = '/';
let isEditMode = false;
let editingFilePath = '';
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.category-section').forEach(el => {
        const index = parseInt(el.dataset.catIndex);
        if (index >= categoryCounter) categoryCounter = index + 1;
    });
});
// ============================================
// 탭 전환 (Robust)
// ============================================
function switchTab(tab, btn) {
    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
    if (btn) {
        btn.classList.add('active');
    } else {
        let idx = 1;
        if (tab === 'files') idx = 2;
        if (tab === 'ai') idx = 3;
        if (tab === 'backup') idx = 4;
        if (tab === 'settings') idx = 5;
        const targetBtn = document.querySelector(`.tab:nth-child(${idx})`);
        if (targetBtn) targetBtn.classList.add('active');
    }
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    const content = document.getElementById(tab + '-tab');
    if (content) content.classList.add('active');
    if (tab === 'files') loadFileList(currentPath);
    else if (tab === 'ai') loadAIFileList();
    // settings 탭은 PHP에서 이미 값을 채워서 렌더링하므로 추가 로드 불필요할 수 있으나,
    // 최신 상태 확인을 위해 API 호출 가능
    else if (tab === 'settings') loadSettings();
}
// ============================================
// 링크 관리
// ============================================
function addCategory() {
    const div = document.createElement('div');
    div.className = 'category-section';
    div.dataset.catIndex = categoryCounter;
    div.innerHTML = `
        <div class="category-header" style="display:flex; justify-content:space-between; margin-bottom:15px; border-bottom:1px solid #eee; padding-bottom:10px;">
            <input type="text" class="category-name" placeholder="새 카테고리 이름" required>
            <button type="button" class="btn btn-danger btn-small" onclick="removeCategory(this)">삭제</button>
        </div>
        <div class="subcategories-container"></div>
        <button type="button" class="btn btn-sm btn-primary" onclick="addSubcategory(this)" style="margin-top: 10px;">+ 하위 카테고리 추가</button>
    `;
    document.getElementById('categories').appendChild(div);
    categoryCounter++;
}
function addSubcategory(btn) {
    const container = btn.previousElementSibling;
    const subIndex = container.children.length;
    const div = document.createElement('div');
    div.className = 'subcategory-section';
    div.dataset.subIndex = subIndex;
    div.innerHTML = `
        <div class="subcategory-header" style="display:flex; justify-content:space-between; margin-bottom:10px;">
            <input type="text" class="subcategory-name" placeholder="하위 카테고리 이름" required>
            <button type="button" class="btn btn-danger btn-small" onclick="removeSubcategory(this)">삭제</button>
        </div>
        <div class="links-container"></div>
        <button type="button" class="btn btn-sm btn-outline" style="margin-top:10px; width:100%; border-style:dashed;" onclick="addLink(this)">+ 링크 추가</button>
    `;
    container.appendChild(div);
}
function addLink(btn) {
    const container = btn.previousElementSibling;
    const div = document.createElement('div');
    div.className = 'link-item';
    div.innerHTML = `
        <input type="text" class="link-name" placeholder="링크 명">
        <input type="text" class="link-url" placeholder="URL">
        <input type="text" class="link-desc" placeholder="설명">
        <select class="link-role" style="padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
            <option value="associate">⚪ 준회원</option>
            <option value="user">🔵 일반회원</option>
            <option value="premium">🟡 우수회원</option>
            <option value="staff">🟣 부관리자</option>
            <option value="admin">🔴 관리자</option>
        </select>
        <button type="button" class="btn btn-danger btn-small" onclick="removeLink(this)">X</button>
    `;
    container.appendChild(div);
}
function removeCategory(btn) { if (confirm('정말 삭제하시겠습니까?')) btn.closest('.category-section').remove(); }
function removeSubcategory(btn) { if (confirm('정말 삭제하시겠습니까?')) btn.closest('.subcategory-section').remove(); }
function removeLink(btn) { if (confirm('정말 삭제하시겠습니까?')) btn.closest('.link-item').remove(); }
async function saveLinks() {
    const categories = [];
    document.querySelectorAll('#categories .category-section').forEach(catEl => {
        const catInput = catEl.querySelector('.category-name');
        if (!catInput) return; // 만약 input이 없다면 스킵 (안전장치)
        const catName = catInput.value;
        const subcategories = [];
        catEl.querySelectorAll('.subcategory-section').forEach(subEl => {
            const subName = subEl.querySelector('.subcategory-name').value;
            const links = [];
            subEl.querySelectorAll('.link-item').forEach(linkEl => {
                links.push({
                    name: linkEl.querySelector('.link-name').value,
                    url: linkEl.querySelector('.link-url').value,
                    desc: linkEl.querySelector('.link-desc').value,
                    role: linkEl.querySelector('.link-role').value
                });
            });
            subcategories.push({ name: subName, links: links });
        });
        categories.push({ name: catName, subcategories: subcategories });
    });
    try {
        const response = await fetch('../api/admin-handler.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'save_links=1&categories=' + encodeURIComponent(JSON.stringify(categories))
        });
        const result = await response.json();
        showMessage(result.message, result.success ? 'success' : 'error');
    } catch (error) {
        console.error('링크 저장 에러:', error);
        showMessage('링크 저장 실패', 'error');
    }
}
// ============================================
// 파일 관리
// ============================================
// ============================================
// 파일 관리
// ============================================
async function loadFileList(path, containerId = 'fileList') {
    currentPath = path;
    const breadcrumb = document.getElementById('breadcrumb');
    if (breadcrumb) breadcrumb.textContent = path || '/';
    try {
        const response = await fetch(`file-manager.php?action=list&path=${encodeURIComponent(path)}`);
        const data = await response.json();
        let html = '';
        if (path !== '/' && path !== '') {
            const parentPath = path.split('/').slice(0, -1).join('/') || '/';
            html += `<div class="folder-item" onclick="loadFileList('${parentPath}', '${containerId}')"><span class="folder-icon">⬆️</span><span>..</span></div>`;
        }
        data.items.forEach(item => {
            if (item.type === 'folder') {
                html += `<div class="folder-item" onclick="selectFolder('${item.path}')" ondblclick="loadFileList('${item.path}', '${containerId}')"><span class="folder-icon">📁</span><span>${item.name}</span></div>`;
            } else {
                const size = (item.size / 1024).toFixed(2);
                let onClickAction = (containerId === 'aiFileList') ? `selectAIFile('${item.path}')` : `loadFile('${item.path}')`;
                html += `<div class="file-item" onclick="${onClickAction}"><span class="file-icon">📄</span><span>${item.name}</span><span style="margin-left:auto;color:#999;font-size:12px;">${size} KB</span></div>`;
            }
        });
        if (html === '') html = '<div style="padding: 20px; text-align: center; color: #999;">빈 폴더입니다</div>';
        const container = document.getElementById(containerId);
        if (container) container.innerHTML = html;
    } catch (error) {
        const container = document.getElementById(containerId);
        if (container) container.innerHTML = '<div style="padding: 20px; text-align: center; color: #999;">로딩 실패</div>';
    }
}
// AI 파일 선택 시 처리 (프롬프트에 추가)
function selectAIFile(path) {
    const promptInput = document.getElementById('aiChatPrompt');
    if (promptInput) {
        promptInput.value += ` 참고파일: ${path} `;
        promptInput.focus();
    }
}
function selectFolder(path) {
    selectedFolder = path;
    document.getElementById('selectedPath').value = path;
    document.querySelectorAll('.folder-item, .file-item').forEach(item => item.classList.remove('selected'));
    if (event) event.currentTarget.classList.add('selected');
    clearEditor();
}
async function loadFile(path) {
    try {
        const response = await fetch(`file-manager.php?action=read&path=${encodeURIComponent(path)}`);
        const data = await response.json();
        if (data.success) {
            isEditMode = true;
            editingFilePath = path;
            document.getElementById('editorTitle').textContent = '✏️ 파일 편집: ' + data.fileName;
            document.getElementById('saveBtn').textContent = 'Save File';
            document.getElementById('fileName').value = data.fileName;
            document.getElementById('fileCode').value = data.content;
            document.getElementById('editingFilePath').value = path;
        } else {
            showMessage(data.message, 'error');
        }
    } catch (error) {
        console.error('파일 로드 에러:', error);
    }
}
async function createFolder() {
    const folderName = prompt('생성할 폴더 이름:');
    if (!folderName) return;
    try {
        const response = await fetch('file-manager.php?action=create_folder', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ path: currentPath, folderName: folderName })
        });
        const result = await response.json();
        if (result.success) { showMessage('폴더 생성 완료', 'success'); loadFileList(currentPath); }
        else showMessage(result.message, 'error');
    } catch (e) { showMessage('폴더 생성 실패', 'error'); }
}
async function saveFile() {
    const fileName = document.getElementById('fileName').value.trim();
    const content = document.getElementById('fileCode').value;
    const path = isEditMode ? editingFilePath : currentPath; // 편집모드면 파일경로, 아니면 현재 폴더
    if (!fileName) { showMessage('파일명을 입력하세요.', 'error'); return; }
    try {
        const action = isEditMode ? 'update' : 'create';
        const response = await fetch(`file-manager.php?action=${action}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                path: path,
                fileName: fileName, // create일때만 유효
                content: content
            })
        });
        const result = await response.json();
        if (result.success) { showMessage('저장 완료', 'success'); if (!isEditMode) loadFileList(currentPath); }
        else showMessage(result.message, 'error');
    } catch (e) { showMessage('저장 실패', 'error'); }
}
function clearEditor() {
    isEditMode = false;
    editingFilePath = '';
    document.getElementById('editorTitle').textContent = '📝 파일 생성';
    document.getElementById('fileName').value = '';
    document.getElementById('fileCode').value = '';
}
// ============================================
// AI 및 기타 공통 함수
// ============================================
function showMessage(message, type) {
    const container = document.getElementById('message-container');
    const div = document.createElement('div');
    div.className = `message ${type}`;
    div.textContent = message;
    div.style.padding = '15px';
    div.style.marginBottom = '10px';
    div.style.borderRadius = '5px';
    div.style.color = 'white';
    div.style.backgroundColor = type === 'success' ? '#2ecc71' : '#e74c3c';
    div.style.boxShadow = '0 2px 5px rgba(0,0,0,0.2)';
    div.style.animation = 'fadeIn 0.3s';
    container.appendChild(div);
    setTimeout(() => div.remove(), 3000);
}
// AI 기능
async function loadAIFileList() {
    loadFileList('/', 'aiFileList');
}
function clearAIChat() {
    document.getElementById('aiChatMessages').innerHTML = '<div class="chat-message system"><strong>💡 초기화됨</strong><br>대화가 초기화되었습니다.</div>';
}
async function sendAIMessage() {
    const promptInput = document.getElementById('aiChatPrompt');
    const msg = promptInput.value.trim();
    if (!msg) return;
    // 1. 사용자 메시지 표시
    const container = document.getElementById('aiChatMessages');
    container.innerHTML += `<div class="chat-message user"><strong>👤 You</strong><br>${msg.replace(/\n/g, '<br>')}</div>`;
    promptInput.value = '';
    container.scrollTop = container.scrollHeight;
    // 2. 선택된 AI 모델 가져오기 (설정 탭의 값 활용)
    // 우선 설정 탭의 값을 가져오거나, 없으면 기본값 사용
    let selectedAI = 'claude';
    const settingSelect = document.getElementById('setting-default-ai');
    if (settingSelect) {
        selectedAI = settingSelect.value;
    }
    // 3. 로딩 표시
    const loadingId = 'loading-' + Date.now();
    container.innerHTML += `<div id="${loadingId}" class="chat-message assistant"><strong>🤖 AI (${selectedAI})</strong><br>생각 중...</div>`;
    container.scrollTop = container.scrollHeight;
    try {
        // 4. API 호출
        // claude-api.php는 action=chat, messages=[...], ai=모델명 을 받음
        const response = await fetch('../api/claude-api.php?action=chat', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'chat',
                ai: selectedAI,
                messages: [{ role: 'user', content: msg }]
            })
        });
        const data = await response.json();
        const loadingEl = document.getElementById(loadingId);
        if (data.success) {
            // 응답 텍스트 처리 (마크다운 등은 추후 적용, 현재는 텍스트)
            loadingEl.innerHTML = `<strong>🤖 AI (${selectedAI})</strong><br>${data.message.replace(/\n/g, '<br>')}`;
            // 제안된 변경사항(proposals)이 있으면 버튼 표시
            if (data.proposals && data.proposals.length > 0) {
                data.proposals.forEach(prop => {
                    const btnId = 'btn-' + prop.id;
                    let btnText = '비명시적 작업';
                    let actionType = prop.type;
                    if (actionType === 'file') btnText = `파일 생성/수정: ${prop.path}`;
                    else if (actionType === 'sql') btnText = `SQL 실행`;
                    else if (actionType === 'delete') btnText = `파일 삭제: ${prop.path}`;
                    loadingEl.innerHTML += `
                        <div style="margin-top:10px; padding:10px; background:#fff; border-radius:5px; border:1px solid #ddd;">
                            <p><strong>${btnText}</strong></p>
                            <p style="font-size:0.9em; color:#666;">${prop.reason}</p>
                            <button id="${btnId}" class="btn btn-sm btn-success" onclick="executeProposal('${prop.id}', '${actionType}')">승인 및 실행</button>
                        </div>
                    `;
                    // 제안 데이터를 메모리에 저장 (실행 시 사용)
                    window.proposals = window.proposals || {};
                    window.proposals[prop.id] = prop;
                });
            }
        } else {
            loadingEl.innerHTML = `<strong>🚫 Error</strong><br>${data.error || '응답을 받아오지 못했습니다.'}`;
        }
    } catch (error) {
        console.error('AI Error:', error);
        const loadingEl = document.getElementById(loadingId);
        if (loadingEl) loadingEl.innerHTML = `<strong>🚫 통신 오류</strong><br>${error.message}`;
    }
}
async function executeProposal(id, type) {
    if (!window.proposals || !window.proposals[id]) return;
    const prop = window.proposals[id];
    if (!confirm('정말 실행하시겠습니까?')) return;
    try {
        const response = await fetch('../api/claude-api.php?action=execute', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(prop)
        });
        const result = await response.json();
        if (result.success) {
            alert('성공적으로 실행되었습니다: ' + result.message);
            document.getElementById('btn-' + id).disabled = true;
            document.getElementById('btn-' + id).textContent = '실행 완료';
        } else {
            alert('실행 실패: ' + result.message);
        }
    } catch (e) {
        alert('실행 중 오류 발생');
    }
}
// ============================================
// 설정 관리 (Real Implementation)
// ============================================
async function loadSettings() {
    try {
        const response = await fetch('../api/settings-api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'get' })
        });
        const result = await response.json();
        if (result.success) {
            document.getElementById('setting-db-host').value = result.settings.db_host;
            document.getElementById('setting-db-name').value = result.settings.db_name;
            document.getElementById('setting-db-user').value = result.settings.db_user;
            document.getElementById('setting-db-pass').value = result.settings.db_pass;
            document.getElementById('setting-claude-key').value = result.settings.claude_api_key;
            document.getElementById('setting-gemini-key').value = result.settings.gemini_api_key;
            document.getElementById('setting-openai-key').value = result.settings.openai_api_key;
            document.getElementById('setting-default-ai').value = result.settings.default_ai;
        }
    } catch (error) {
        console.error('설정 로드 실패:', error);
    }
}
async function saveSettings() {
    const settings = {
        action: 'save',
        db_host: document.getElementById('setting-db-host').value,
        db_name: document.getElementById('setting-db-name').value,
        db_user: document.getElementById('setting-db-user').value,
        db_pass: document.getElementById('setting-db-pass').value,
        claude_api_key: document.getElementById('setting-claude-key').value,
        gemini_api_key: document.getElementById('setting-gemini-key').value,
        openai_api_key: document.getElementById('setting-openai-key').value,
        remote_url: document.getElementById('setting-remote-url').value,
        remote_key: document.getElementById('setting-remote-key').value,
        default_ai: document.getElementById('setting-default-ai').value
    };
    if (!settings.db_host || !settings.db_name) {
        showMessage('DB 설정을 입력해주세요', 'error');
        return;
    }
    try {
        const response = await fetch('../api/settings-api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(settings)
        });
        const result = await response.json();
        if (result.success) showMessage('설정이 저장되었습니다', 'success');
        else showMessage(result.message || '설정 저장 실패', 'error');
    } catch (error) {
        console.error('설정 저장 에러:', error);
        showMessage('설정 저장 실패', 'error');
    }
}