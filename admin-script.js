// admin-script.js - 관리자 페이지 JavaScript

let categoryCounter = 0;
let currentPath = '/';
let selectedFolder = '/';
let isEditMode = false;
let editingFilePath = '';

// 페이지 로드 시 초기화
document.addEventListener('DOMContentLoaded', function() {
    // 카테고리 카운터 초기화
    document.querySelectorAll('.category-section').forEach(el => {
        const index = parseInt(el.dataset.catIndex);
        if (index >= categoryCounter) categoryCounter = index + 1;
    });
});

// ============================================
// 탭 전환
// ============================================
function switchTab(tab) {
    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    
    if (tab === 'links') {
        document.querySelector('.tab:nth-child(1)').classList.add('active');
        document.getElementById('links-tab').classList.add('active');
    } else if (tab === 'files') {
        document.querySelector('.tab:nth-child(2)').classList.add('active');
        document.getElementById('files-tab').classList.add('active');
        loadFileList(currentPath);
    } else if (tab === 'ai') {
        document.querySelector('.tab:nth-child(3)').classList.add('active');
        document.getElementById('ai-tab').classList.add('active');
        loadAIFileList();
    } else if (tab === 'backup') {
        document.querySelector('.tab:nth-child(4)').classList.add('active');
        document.getElementById('backup-tab').classList.add('active');
    }
}

// ============================================
// 링크 관리 함수들
// ============================================

// 카테고리 추가
function addCategory() {
    const div = document.createElement('div');
    div.className = 'category-section';
    div.dataset.catIndex = categoryCounter;
    div.innerHTML = `
        <div class="category-header">
            <input type="text" class="category-name" placeholder="새 카테고리 이름" required>
            <button type="button" class="btn btn-danger btn-small" onclick="removeCategory(this)">카테고리 삭제</button>
        </div>
        <div class="subcategories-container"></div>
        <button type="button" class="btn btn-small" onclick="addSubcategory(this)" style="margin-top: 10px;">+ 하위 카테고리 추가</button>
    `;
    document.getElementById('categories').appendChild(div);
    categoryCounter++;
}

// 하위 카테고리 추가
function addSubcategory(btn) {
    const container = btn.previousElementSibling;
    const subIndex = container.children.length;
    
    const div = document.createElement('div');
    div.className = 'subcategory-section';
    div.dataset.subIndex = subIndex;
    div.innerHTML = `
        <div class="subcategory-header">
            <input type="text" class="subcategory-name" placeholder="하위 카테고리 이름" required>
            <button type="button" class="btn btn-danger btn-small" onclick="removeSubcategory(this)">하위 카테고리 삭제</button>
        </div>
        <div class="links-container"></div>
        <button type="button" class="btn btn-small" onclick="addLink(this)">+ 링크 추가</button>
    `;
    container.appendChild(div);
}

// 링크 추가
function addLink(btn) {
    const container = btn.previousElementSibling;
    const div = document.createElement('div');
    div.className = 'link-item';
    div.innerHTML = `
        <label>링크 이름</label>
        <input type="text" class="link-name" placeholder="예: 시간표 관리" required>
        <label>URL</label>
        <input type="text" class="link-url" placeholder="예: /schedule/index.php" required>
        <label>설명</label>
        <input type="text" class="link-desc" placeholder="간단한 설명">
        <button type="button" class="btn btn-danger btn-small" style="margin-top: 10px;" onclick="removeLink(this)">링크 삭제</button>
    `;
    container.appendChild(div);
}

// 카테고리 삭제
function removeCategory(btn) {
    if (confirm('이 카테고리를 삭제하시겠습니까?')) {
        btn.closest('.category-section').remove();
    }
}

// 하위 카테고리 삭제
function removeSubcategory(btn) {
    if (confirm('이 하위 카테고리를 삭제하시겠습니까?')) {
        btn.closest('.subcategory-section').remove();
    }
}

// 링크 삭제
function removeLink(btn) {
    if (confirm('이 링크를 삭제하시겠습니까?')) {
        btn.closest('.link-item').remove();
    }
}

// 링크 저장
async function saveLinks() {
    const categories = [];
    
    document.querySelectorAll('.category-section').forEach((catSection, catIndex) => {
        const catName = catSection.querySelector('.category-name').value.trim();
        if (!catName) return;
        
        const category = {
            name: catName,
            subcategories: []
        };
        
        catSection.querySelectorAll('.subcategory-section').forEach((subSection, subIndex) => {
            const subCatName = subSection.querySelector('.subcategory-name').value.trim();
            if (!subCatName) return;
            
            const subcategory = {
                name: subCatName,
                links: []
            };
            
            subSection.querySelectorAll('.link-item').forEach(linkItem => {
                const name = linkItem.querySelector('.link-name').value.trim();
                const url = linkItem.querySelector('.link-url').value.trim();
                const desc = linkItem.querySelector('.link-desc').value.trim();
                
                if (name && url) {
                    subcategory.links.push({ name, url, desc });
                }
            });
            
            category.subcategories.push(subcategory);
        });
        
        categories.push(category);
    });
    
    try {
        const formData = new FormData();
        formData.append('save_links', '1');
        formData.append('categories', JSON.stringify(categories));
        
        const response = await fetch('admin-handler.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        if (result.success) {
            showMessage(result.message, 'success');
        } else {
            showMessage(result.message, 'error');
        }
    } catch (error) {
        showMessage('저장에 실패했습니다.', 'error');
    }
}

// ============================================
// 파일 관리 함수들
// ============================================

// 파일 목록 로드
async function loadFileList(path) {
    currentPath = path;
    document.getElementById('breadcrumb').textContent = path || '/';
    
    try {
        const response = await fetch(`file-manager.php?action=list&path=${encodeURIComponent(path)}`);
        const data = await response.json();
        
        let html = '';
        
        // 상위 폴더로 가기
        if (path !== '/' && path !== '') {
            const parentPath = path.split('/').slice(0, -1).join('/') || '/';
            html += `
                <div class="folder-item" onclick="loadFileList('${parentPath}')">
                    <span class="folder-icon">⬆️</span>
                    <span>..</span>
                </div>
            `;
        }
        
        // 폴더와 파일 표시
        data.items.forEach(item => {
            if (item.type === 'folder') {
                html += `
                    <div class="folder-item" onclick="selectFolder('${item.path}')" ondblclick="loadFileList('${item.path}')">
                        <span class="folder-icon">📁</span>
                        <span>${item.name}</span>
                    </div>
                `;
            } else {
                const size = (item.size / 1024).toFixed(2);
                html += `
                    <div class="file-item" onclick="loadFile('${item.path}')">
                        <span class="file-icon">📄</span>
                        <span>${item.name}</span>
                        <span style="margin-left: auto; color: #999; font-size: 12px;">${size} KB</span>
                    </div>
                `;
            }
        });
        
        if (html === '') {
            html = '<div style="padding: 20px; text-align: center; color: #999;">빈 폴더입니다</div>';
        }
        
        document.getElementById('fileList').innerHTML = html;
        
    } catch (error) {
        console.error('파일 목록 로드 에러:', error);
        document.getElementById('fileList').innerHTML = '<div style="padding: 20px; text-align: center; color: #999;">파일을 불러오는 중...</div>';
    }
}

// 폴더 선택
function selectFolder(path) {
    selectedFolder = path;
    document.getElementById('selectedPath').value = path;
    
    // 선택 표시
    document.querySelectorAll('.folder-item, .file-item').forEach(item => {
        item.classList.remove('selected');
    });
    event.currentTarget.classList.add('selected');
    
    // 편집 모드 해제
    clearEditor();
}

// 파일 로드 (편집용)
async function loadFile(path) {
    try {
        const response = await fetch(`file-manager.php?action=read&path=${encodeURIComponent(path)}`);
        const data = await response.json();
        
        if (data.success) {
            // 편집 모드로 전환
            isEditMode = true;
            editingFilePath = path;
            
            document.getElementById('editorTitle').textContent = '✏️ 파일 편집';
            document.getElementById('saveBtn').textContent = '💾 파일 수정하기';
            document.getElementById('saveBtn').onclick = updateFile;
            
            document.getElementById('fileName').value = data.fileName;
            document.getElementById('fileName').readOnly = true;
            document.getElementById('fileCode').value = data.content;
            document.getElementById('editingFilePath').value = path;
            document.getElementById('selectedPath').value = path.substring(0, path.lastIndexOf('/')) || '/';
            
            // 선택 표시
            document.querySelectorAll('.folder-item, .file-item').forEach(item => {
                item.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
            
            showMessage('파일을 불러왔습니다. 수정 후 저장하세요.', 'success');
        } else {
            showMessage(data.message, 'error');
        }
    } catch (error) {
        console.error('파일 로드 에러:', error);
    }
}

// 폴더 생성
async function createFolder() {
    const folderName = prompt('생성할 폴더 이름을 입력하세요:');
    if (!folderName) return;
    
    try {
        const response = await fetch('file-manager.php?action=mkdir', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                path: currentPath,
                folderName: folderName
            })
        });
        
        const result = await response.json();
        if (result.success) {
            showMessage(result.message, 'success');
            loadFileList(currentPath);
        } else {
            showMessage(result.message, 'error');
        }
    } catch (error) {
        console.error('폴더 생성 에러:', error);
        showMessage('폴더 생성에 실패했습니다.', 'error');
    }
}

// 파일 생성
async function saveFile() {
    const fileName = document.getElementById('fileName').value.trim();
    const fileCode = document.getElementById('fileCode').value;
    
    if (!fileName) {
        showMessage('파일명을 입력하세요.', 'error');
        return;
    }
    
    if (!fileCode) {
        showMessage('코드를 입력하세요.', 'error');
        return;
    }
    
    try {
        const response = await fetch('file-manager.php?action=create', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                path: selectedFolder,
                fileName: fileName,
                content: fileCode
            })
        });
        
        const result = await response.json();
        if (result.success) {
            showMessage(result.message, 'success');
            loadFileList(currentPath);
            clearEditor();
        } else {
            showMessage(result.message, 'error');
        }
    } catch (error) {
        console.error('파일 생성 에러:', error);
        showMessage('파일 생성에 실패했습니다.', 'error');
    }
}

// 파일 수정
async function updateFile() {
    const fileCode = document.getElementById('fileCode').value;
    const filePath = document.getElementById('editingFilePath').value;
    
    if (!filePath) {
        showMessage('파일 경로가 없습니다.', 'error');
        return;
    }
    
    if (!fileCode) {
        showMessage('코드를 입력하세요.', 'error');
        return;
    }
    
    try {
        const response = await fetch('file-manager.php?action=update', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                path: filePath,
                content: fileCode
            })
        });
        
        const result = await response.json();
        if (result.success) {
            showMessage(result.message, 'success');
            loadFileList(currentPath);
        } else {
            showMessage(result.message, 'error');
        }
    } catch (error) {
        console.error('파일 수정 에러:', error);
        showMessage('파일 수정에 실패했습니다.', 'error');
    }
}

// 에디터 초기화
function clearEditor() {
    isEditMode = false;
    editingFilePath = '';
    
    document.getElementById('editorTitle').textContent = '📝 파일 생성';
    document.getElementById('saveBtn').textContent = '🚀 파일 생성하기';
    document.getElementById('saveBtn').onclick = saveFile;
    
    document.getElementById('fileName').value = '';
    document.getElementById('fileName').readOnly = false;
    document.getElementById('fileCode').value = '';
    document.getElementById('editingFilePath').value = '';
}

// 메시지 표시
function showMessage(message, type) {
    const container = document.getElementById('message-container');
    const div = document.createElement('div');
    div.className = `message ${type}`;
    div.textContent = message;
    container.innerHTML = '';
    container.appendChild(div);
    
    setTimeout(() => {
        div.remove();
    }, 5000);
}

// ============================================
// AI 채팅 기능
// ============================================

let chatHistory = [];
let lastAICodeBlock = '';
let aiSelectedFile = null;

// AI 탭 파일 목록 로드
async function loadAIFileList() {
    try {
        const response = await fetch('file-manager.php?action=list&path=/');
        const data = await response.json();
        
        let html = '';
        
        if (data.items && data.items.length > 0) {
            data.items.forEach(item => {
                if (item.type === 'file') {
                    html += `
                        <div class="ai-file-item" onclick="selectAIFile('${item.path}', '${item.name}')">
                            <span class="file-icon">📄</span>
                            <span>${item.name}</span>
                        </div>
                    `;
                }
            });
        }
        
        if (html === '') {
            html = '<div style="padding: 20px; text-align: center; color: #999;">파일이 없습니다</div>';
        }
        
        document.getElementById('aiFileList').innerHTML = html;
        
    } catch (error) {
        console.error('AI 파일 목록 로드 에러:', error);
    }
}

// AI 탭에서 파일 선택
async function selectAIFile(path, name) {
    aiSelectedFile = { path, name };
    
    // 선택 표시
    document.querySelectorAll('.ai-file-item').forEach(item => {
        item.classList.remove('selected');
    });
    event.currentTarget.classList.add('selected');
    
    // 파일 내용 로드
    try {
        const response = await fetch(`file-manager.php?action=read&path=${encodeURIComponent(path)}`);
        const data = await response.json();
        
        if (data.success) {
            addAIChatMessage('system', `📁 ${name} 파일을 선택했습니다. 수정을 요청하세요!`);
        }
    } catch (error) {
        console.error('파일 로드 에러:', error);
    }
}

// AI 대화 계속하기 (Tool 결과 후 자동 호출)
async function continueAIConversation() {
    document.getElementById('aiSendBtn').disabled = true;
    
    try {
        const response = await fetch('claude-api.php?action=chat', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                messages: chatHistory,
                ai: document.getElementById('setting-default-ai')?.value || 'claude'
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            // AI 응답 추가
            if (result.message) {
                addAIChatMessage('assistant', result.message);
                
                chatHistory.push({
                    role: 'assistant',
                    content: result.message
                });
            }
            
            // 또 Tool 결과가 있으면 재귀 호출
            if (result.tool_results && result.tool_results.length > 0) {
                result.tool_results.forEach(toolResult => {
                    if (toolResult.tool === 'scan_folder') {
                        addAIChatMessage('system', `📂 폴더 스캔: ${toolResult.path} (${toolResult.total}개)`);
                    } else if (toolResult.tool === 'read_file') {
                        if (!toolResult.error) {
                            addAIChatMessage('system', `📖 파일 읽기: ${toolResult.path}`);
                        }
                    }
                });
                
                chatHistory.push({
                    role: 'user',
                    content: `Tool 실행 결과: ${JSON.stringify(result.tool_results)}`
                });
                
                setTimeout(() => continueAIConversation(), 500);
                return;
            }
            
            // 제안이 있으면 표시
            if (result.proposals && result.proposals.length > 0) {
                result.proposals.forEach(proposal => {
                    showApprovalCard(proposal);
                });
            }
        }
    } catch (error) {
        console.error('AI 계속 에러:', error);
    } finally {
        document.getElementById('aiSendBtn').disabled = false;
    }
}

// AI에게 메시지 전송
async function sendAIMessage() {
    const prompt = document.getElementById('aiChatPrompt').value.trim();
    
    if (!prompt) {
        showMessage('메시지를 입력하세요.', 'error');
        return;
    }
    
    let currentCode = '';
    let fileName = '';
    
    // 선택된 파일이 있으면 내용 로드
    if (aiSelectedFile) {
        try {
            const response = await fetch(`file-manager.php?action=read&path=${encodeURIComponent(aiSelectedFile.path)}`);
            const data = await response.json();
            if (data.success) {
                currentCode = data.content;
                fileName = aiSelectedFile.name;
            }
        } catch (error) {
            console.error('파일 읽기 에러:', error);
        }
    }
    
    // 사용자 메시지 추가
    addAIChatMessage('user', prompt);
    
    // 입력창 비우기
    document.getElementById('aiChatPrompt').value = '';
    
    // 로딩 표시
    const loadingMsg = addAIChatMessage('system', '🤔 AI가 분석 중입니다...');
    document.getElementById('aiSendBtn').disabled = true;
    
    // 대화 히스토리에 추가
    chatHistory.push({
        role: 'user',
        content: prompt
    });
    
    try {
        const response = await fetch('claude-api.php?action=chat', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                messages: chatHistory,
                ai: document.getElementById('setting-default-ai')?.value || 'claude',
                currentCode: currentCode,
                fileName: fileName
            })
        });
        
        const result = await response.json();
        
        // 로딩 메시지 제거
        loadingMsg.remove();
        
        if (result.success) {
            // AI 응답 추가
            if (result.message) {
                addAIChatMessage('assistant', result.message);
                
                // 대화 히스토리에 추가
                chatHistory.push({
                    role: 'assistant',
                    content: result.message
                });
            }
            
            // Tool 결과 표시
            if (result.tool_results && result.tool_results.length > 0) {
                result.tool_results.forEach(toolResult => {
                    if (toolResult.tool === 'scan_folder') {
                        addAIChatMessage('system', `📂 폴더 스캔 완료: ${toolResult.path} (${toolResult.total}개 항목)`);
                    } else if (toolResult.tool === 'read_file') {
                        if (toolResult.error) {
                            addAIChatMessage('system', `❌ 파일 읽기 실패: ${toolResult.path}`);
                        } else {
                            addAIChatMessage('system', `📖 파일 읽기 완료: ${toolResult.path} (${toolResult.size}바이트)`);
                        }
                    }
                });
                
                // Tool 결과가 있으면 자동으로 다시 Claude에게 전송
                addAIChatMessage('system', '🔄 AI가 결과를 분석하고 있습니다...');
                
                // Tool 결과를 대화에 추가하고 재호출
                chatHistory.push({
                    role: 'user',
                    content: `Tool 실행 결과: ${JSON.stringify(result.tool_results)}`
                });
                
                // 자동으로 다시 호출
                setTimeout(() => {
                    continueAIConversation();
                }, 500);
                
                return; // 제안 처리는 다음 응답에서
            }
            
            // 제안(Proposal)이 있으면 승인 카드 표시
            if (result.proposals && result.proposals.length > 0) {
                result.proposals.forEach(proposal => {
                    showApprovalCard(proposal);
                });
            }
            
            // Tool 결과 표시
            if (result.tool_results && result.tool_results.length > 0) {
                result.tool_results.forEach(toolResult => {
                    if (toolResult.result && typeof toolResult.result === 'object') {
                        if (toolResult.result.items) {
                            // 폴더 스캔 결과
                            showFolderScanResult(toolResult.result);
                        } else if (toolResult.result.content) {
                            // 파일 읽기 결과는 AI가 분석하므로 별도 표시 안 함
                            console.log('File read:', toolResult.result.path);
                        }
                    }
                });
            }
            
        } else {
            addAIChatMessage('system', '❌ 오류: ' + result.message);
        }
        
    } catch (error) {
        loadingMsg.remove();
        console.error('AI 요청 에러:', error);
        addAIChatMessage('system', '❌ AI 요청에 실패했습니다.');
    } finally {
        document.getElementById('aiSendBtn').disabled = false;
    }
}

// 승인 카드 표시 (DOM 방식)
function showApprovalCard(proposal) {
    const container = document.getElementById('aiChatMessages');
    
    // 메인 카드
    const card = document.createElement('div');
    card.className = 'approval-card';
    card.dataset.proposalId = proposal.id;
    
    // Action 타입별 텍스트와 아이콘
    let actionText = '';
    let icon = '';
    let isSQL = proposal.type === 'sql';
    
    if (isSQL) {
        actionText = 'SQL 실행';
        icon = '🗄️';
    } else {
        switch(proposal.action) {
            case 'create':
                actionText = '파일 생성';
                icon = '📝';
                break;
            case 'update':
                actionText = '파일 수정';
                icon = '✏️';
                break;
            default:
                actionText = proposal.action || '파일 작업';
                icon = '⚙️';
        }
    }
    
    // 헤더
    const header = document.createElement('div');
    header.className = 'approval-header';
    const headerTitle = document.createElement('strong');
    headerTitle.textContent = `${icon} ${actionText} 승인 요청`;
    const badge = document.createElement('span');
    badge.className = 'approval-badge';
    badge.textContent = '승인 대기';
    header.appendChild(headerTitle);
    header.appendChild(badge);
    
    // 컨텐츠
    const content = document.createElement('div');
    content.className = 'approval-content';
    
    const reason = document.createElement('div');
    reason.className = 'approval-reason';
    
    if (isSQL) {
        reason.innerHTML = `<strong>💡 이유:</strong> ${escapeHtml(proposal.reason)}<br><strong>📝 SQL:</strong><pre style="background:#2d2d2d;color:#f8f8f2;padding:10px;border-radius:4px;margin-top:10px;overflow-x:auto;">${escapeHtml(proposal.query)}</pre>`;
    } else {
        reason.innerHTML = `<strong>📋 경로:</strong> ${escapeHtml(proposal.path)}<br><strong>💡 이유:</strong> ${escapeHtml(proposal.reason)}`;
        
        // 코드 미리보기
        const details = document.createElement('details');
        details.style.marginTop = '15px';
        const summary = document.createElement('summary');
        summary.style.cursor = 'pointer';
        summary.style.marginBottom = '10px';
        summary.style.fontWeight = 'bold';
        const lines = proposal.content.split('\n');
        summary.textContent = `📄 코드 미리보기 (${lines.length}줄)`;
        
        const codeDiv = document.createElement('div');
        codeDiv.className = 'approval-code';
        const preview = lines.slice(0, 100).join('\n');
        codeDiv.textContent = preview + (lines.length > 100 ? '\n\n... (더 많은 내용 있음)' : '');
        
        details.appendChild(summary);
        details.appendChild(codeDiv);
        content.appendChild(details);
    }
    
    // 액션 버튼
    const actions = document.createElement('div');
    actions.className = 'approval-actions';
    actions.style.marginTop = '15px';
    
    const approveBtn = document.createElement('button');
    approveBtn.className = 'btn btn-approve';
    approveBtn.textContent = '✅ 승인 및 실행';
    approveBtn.addEventListener('click', function() {
        console.log('승인 버튼 클릭됨', proposal);
        // proposal 객체 전체를 전달
        approveProposal(proposal);
    });
    
    const rejectBtn = document.createElement('button');
    rejectBtn.className = 'btn btn-reject';
    rejectBtn.textContent = '❌ 거절';
    rejectBtn.addEventListener('click', function() {
        console.log('거절 버튼 클릭됨');
        rejectProposal(proposal.id);
    });
    
    actions.appendChild(approveBtn);
    actions.appendChild(rejectBtn);
    
    // 조립
    card.appendChild(header);
    card.appendChild(content);
    card.appendChild(actions);
    
    container.appendChild(card);
    container.scrollTop = container.scrollHeight;
}

// 제안 승인
async function approveProposal(proposal) {
    const card = document.querySelector(`[data-proposal-id="${proposal.id}"]`);
    if (!card) return;
    
    try {
        const body = proposal.type === 'sql' 
            ? { type: 'sql', query: proposal.query }
            : { type: 'file', path: proposal.path, content: proposal.content };
            
        const response = await fetch('claude-api.php?action=execute', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(body)
        });
        
        const result = await response.json();
        
        if (result.success) {
            card.style.background = '#d4edda';
            card.style.borderColor = '#c3e6cb';
            card.querySelector('.approval-badge').textContent = '승인됨';
            card.querySelector('.approval-badge').style.background = '#28a745';
            card.querySelector('.approval-badge').style.color = 'white';
            card.querySelector('.approval-actions').innerHTML = '<span style="color: #155724;">✅ 실행 완료</span>';
            
            showMessage(result.message, 'success');
            loadAIFileList(); // 파일 목록 새로고침
        } else {
            showMessage(result.message, 'error');
        }
    } catch (error) {
        console.error('승인 실행 에러:', error);
        showMessage('실행에 실패했습니다.', 'error');
    }
}

// 제안 거절
function rejectProposal(proposalId) {
    const card = document.querySelector(`[data-proposal-id="${proposalId}"]`);
    if (!card) return;
    
    if (confirm('이 제안을 거절하시겠습니까?')) {
        card.style.background = '#f8d7da';
        card.style.borderColor = '#f5c6cb';
        card.querySelector('.approval-badge').textContent = '거절됨';
        card.querySelector('.approval-badge').style.background = '#dc3545';
        card.querySelector('.approval-badge').style.color = 'white';
        card.querySelector('.approval-actions').innerHTML = '<span style="color: #721c24;">❌ 거절됨</span>';
        
        showMessage('제안이 거절되었습니다.', 'success');
    }
}

// 폴더 스캔 결과 표시
function showFolderScanResult(result) {
    const container = document.getElementById('aiChatMessages');
    const div = document.createElement('div');
    div.className = 'chat-message system';
    
    let html = `<strong>📂 폴더 스캔 결과: ${result.path}</strong><br>`;
    html += `파일: ${result.total_files}개, 폴더: ${result.total_folders}개<br><br>`;
    html += '<details><summary style="cursor: pointer;">상세 목록 보기</summary><ul style="margin: 10px 0;">';
    
    result.items.forEach(item => {
        const icon = item.type === 'folder' ? '📁' : '📄';
        const size = item.type === 'file' ? ` (${(item.size / 1024).toFixed(2)} KB)` : '';
        html += `<li>${icon} ${item.name}${size}</li>`;
    });
    
    html += '</ul></details>';
    
    div.innerHTML = html;
    container.appendChild(div);
    container.scrollTop = container.scrollHeight;
}

// HTML 이스케이프
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// JavaScript 문자열 이스케이프
function escapeForJs(text) {
    return text.replace(/\\/g, '\\\\')
               .replace(/`/g, '\\`')
               .replace(/\$/g, '\\$')
               .replace(/\n/g, '\\n')
               .replace(/\r/g, '\\r');
}

// 채팅 메시지 추가 (AI 전용)
function addAIChatMessage(role, content) {
    const container = document.getElementById('aiChatMessages');
    const div = document.createElement('div');
    div.className = `chat-message ${role}`;
    
    let roleText = '';
    if (role === 'user') roleText = '👤 You';
    else if (role === 'assistant') roleText = '🤖 Claude';
    else if (role === 'system') roleText = 'ℹ️ 시스템';
    
    // 마크다운 스타일 코드 블록 처리
    const formattedContent = content.replace(/```(\w*)\n([\s\S]*?)```/g, '<pre><code>$2</code></pre>');
    
    div.innerHTML = `<strong>${roleText}</strong>${formattedContent.replace(/\n/g, '<br>')}`;
    
    container.appendChild(div);
    container.scrollTop = container.scrollHeight;
    
    return div;
}

// 코드 미리보기 표시
function showCodePreview(code, index) {
    const container = document.getElementById('aiChatMessages');
    const div = document.createElement('div');
    div.className = 'file-preview';
    div.innerHTML = `
        <div class="file-preview-header">
            <strong>📄 생성된 코드 #${index + 1}</strong>
            <div class="file-preview-actions">
                <button class="btn btn-small btn-success" onclick="saveAICode(${index}, \`${code.replace(/`/g, '\\`')}\`)">💾 파일로 저장</button>
                <button class="btn btn-small" onclick="copyAICode(\`${code.replace(/`/g, '\\`')}\`)">📋 복사</button>
            </div>
        </div>
        <div class="file-preview-code">${code.replace(/</g, '&lt;').replace(/>/g, '&gt;')}</div>
    `;
    
    container.appendChild(div);
    container.scrollTop = container.scrollHeight;
}

// AI 코드 저장
async function saveAICode(index, code) {
    const fileName = prompt('저장할 파일명을 입력하세요:', 'generated_' + index + '.php');
    if (!fileName) return;
    
    try {
        const response = await fetch('file-manager.php?action=create', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                path: '/',
                fileName: fileName,
                content: code
            })
        });
        
        const result = await response.json();
        if (result.success) {
            showMessage('파일이 생성되었습니다: ' + fileName, 'success');
            loadAIFileList();
        } else {
            showMessage(result.message, 'error');
        }
    } catch (error) {
        console.error('파일 저장 에러:', error);
        showMessage('파일 저장에 실패했습니다.', 'error');
    }
}

// AI 코드 복사
function copyAICode(code) {
    navigator.clipboard.writeText(code).then(() => {
        showMessage('코드가 클립보드에 복사되었습니다!', 'success');
    }).catch(err => {
        console.error('복사 실패:', err);
        showMessage('복사에 실패했습니다.', 'error');
    });
}

// 대화 초기화 (AI 전용)
function clearAIChat() {
    if (confirm('대화 내역을 모두 삭제하시겠습니까?')) {
        chatHistory = [];
        aiSelectedFile = null;
        document.getElementById('aiChatMessages').innerHTML = `
            <div class="chat-message system">
                <strong>💡 환영합니다!</strong>
                왼쪽에서 파일을 선택하거나, 새로운 기능을 요청하세요!<br><br>
                <strong>예시:</strong><br>
                • "login.php 파일 만들어줘"<br>
                • "config.php에 데이터베이스 설정 추가해줘"<br>
                • "users 테이블 만들 SQL 작성해줘"<br>
                • "이 코드 리팩토링해줘"<br>
                • "버그 찾아서 고쳐줘"
            </div>
        `;
        showMessage('대화가 초기화되었습니다.', 'success');
    }
}

// Enter 키로 전송 (AI 전용)
document.addEventListener('DOMContentLoaded', function() {
    const aiChatPrompt = document.getElementById('aiChatPrompt');
    if (aiChatPrompt) {
        aiChatPrompt.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && e.shiftKey) {
                e.preventDefault();
                sendAIMessage();
            }
        });
    }
});

// ============================================
// 설정 관리
// ============================================

async function openSettings() {
    const modal = document.getElementById('settingsModal');
    modal.classList.add('active');
    
    try {
        const response = await fetch('settings-api.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({action: 'get'})
        });
        const result = await response.json();
        
        if (result.success) {
            document.getElementById('setting-db-host').value = result.settings.db_host || '';
            document.getElementById('setting-db-name').value = result.settings.db_name || '';
            document.getElementById('setting-db-user').value = result.settings.db_user || '';
            document.getElementById('setting-db-pass').value = result.settings.db_pass || '';
            document.getElementById('setting-claude-key').value = result.settings.claude_api_key || '';
            document.getElementById('setting-gemini-key').value = result.settings.gemini_api_key || '';
            document.getElementById('setting-openai-key').value = result.settings.openai_api_key || '';
            document.getElementById('setting-default-ai').value = result.settings.default_ai || 'claude';
        }
    } catch (error) {
        console.error('설정 로드 실패:', error);
    }
}

function closeSettings() {
    const modal = document.getElementById('settingsModal');
    modal.classList.remove('active');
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
        default_ai: document.getElementById('setting-default-ai').value
    };
    
    // 필수 값 확인
    if (!settings.db_host || !settings.db_name || !settings.db_user) {
        showMessage('DB 설정을 모두 입력해주세요', 'error');
        return;
    }
    
    // 최소 하나의 AI 키는 있어야 함
    if (!settings.claude_api_key && !settings.gemini_api_key && !settings.openai_api_key) {
        showMessage('최소 하나의 AI API 키를 입력해주세요', 'error');
        return;
    }
    
    try {
        const response = await fetch('settings-api.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(settings)
        });
        
        const result = await response.json();
        
        if (result.success) {
            showMessage('설정이 저장되었습니다', 'success');
            closeSettings();
        } else {
            showMessage(result.message || '설정 저장 실패', 'error');
        }
    } catch (error) {
        console.error('설정 저장 에러:', error);
        showMessage('설정 저장 실패', 'error');
    }
}

// 모달 외부 클릭 시 닫기
document.addEventListener('click', function(e) {
    const modal = document.getElementById('settingsModal');
    if (modal && e.target === modal) {
        closeSettings();
    }
});