<?php
// admin.php - 관리자 대시보드 (Pre-filled Settings)
$rel_path = '../';
require_once '../includes/header.php';
// 권한 체크
if (!$isAdmin) {
    echo "<script>alert('관리자 권한이 필요합니다.'); location.href='../index.php';</script>";
    exit;
}
// DB 연결 설정
// DB 연결 설정
require_once '../includes/config.php';
// ... (rest of code)
// NOTE: I cannot use "... (rest of code)" in replace_file_content if I am targeting the whole file. 
// However, the tool allows block replacement.
// I will target the top block.
// 설정 로드 완료 ($categories, $db_config, $ai_config 사용 가능)
// 기본값 설정 (Warning 방지)
$db_host = $db_config['host'] ?? '';
$db_name = $db_config['dbname'] ?? '';
$db_user = $db_config['username'] ?? '';
$db_pass = $db_config['password'] ?? '';
$default_ai = $ai_config['default_ai'] ?? 'claude';
$claude_key = $ai_config['claude_api_key'] ?? '';
$gemini_key = $ai_config['gemini_api_key'] ?? '';
$openai_key = $ai_config['openai_api_key'] ?? '';
$remote_url = $remote_config['url'] ?? '';
$remote_secret = $remote_config['secret_key'] ?? '';
?>
<style>
    /* Admin Specific Styles */
    .admin-container {
        padding: 20px;
        max-width: 1400px;
        margin: 0 auto;
    }
    .admin-header {
        background: white;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        margin-bottom: 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .tabs {
        display: flex;
        gap: 10px;
        margin-bottom: 20px;
    }
    .tab {
        padding: 12px 24px;
        background: rgba(255, 255, 255, 0.8);
        backdrop-filter: blur(5px);
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-size: 1rem;
        font-weight: 600;
        color: #555;
        transition: all 0.3s;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
    }
    .tab.active {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(118, 75, 162, 0.3);
    }
    .tab-content {
        display: none;
        animation: fadeIn 0.3s ease;
    }
    .tab-content.active {
        display: block;
    }
    /* Link Management Styles */
    .category-section {
        background: white;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        border-left: 5px solid #667eea;
    }
    .subcategory-section {
        background: #f8f9fa;
        border-radius: 8px;
        padding: 15px;
        margin: 15px 0;
        margin-left: 20px;
        border-left: 4px solid #a3b1ff;
        position: relative;
    }
    .link-item {
        display: grid;
        grid-template-columns: 2fr 3fr 3fr 1.5fr 0.5fr;
        gap: 10px;
        align-items: center;
        background: white;
        padding: 10px;
        border-radius: 6px;
        margin-bottom: 10px;
        border: 1px solid #eee;
    }
    .category-name,
    .subcategory-name,
    .link-name,
    .link-url,
    .link-desc {
        width: 100%;
        padding: 8px;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-size: 14px;
    }
    .category-name {
        font-size: 1.2rem;
        font-weight: bold;
        width: auto;
        min-width: 300px;
    }
    .subcategory-name {
        font-weight: bold;
        width: auto;
        min-width: 200px;
    }
    /* File Explorer Styles */
    .file-explorer-container,
    .ai-assistant-container,
    .settings-container {
        display: grid;
        gap: 20px;
        background: white;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        min-height: 700px;
    }
    .file-explorer-container {
        grid-template-columns: 300px 1fr;
    }
    .ai-assistant-container {
        grid-template-columns: 300px 1fr;
    }
    .settings-container {
        display: block;
        max-width: 800px;
        margin: 0 auto;
    }
    /* File/Folder Items */
    .file-browser,
    .ai-file-selector {
        border-right: 1px solid #eee;
        padding-right: 15px;
        display: flex;
        flex-direction: column;
    }
    .file-list,
    .ai-file-list {
        flex: 1;
        overflow-y: auto;
        margin-top: 10px;
        height: 100%;
        min-height: 500px;
        max-height: 600px;
    }
    .file-item,
    .folder-item,
    .ai-file-item {
        padding: 8px 12px;
        cursor: pointer;
        border-radius: 4px;
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 2px;
    }
    .file-item:hover,
    .folder-item:hover,
    .ai-file-item:hover {
        background: #f0f2f5;
    }
    .selected {
        background: #e3f2fd;
        color: #1976d2;
        font-weight: bold;
    }
    /* Editor & AI Chat */
    .file-editor,
    .ai-workspace {
        display: flex;
        flex-direction: column;
        height: 100%;
    }
    .code-editor,
    #fileCode {
        flex: 1;
        width: 100%;
        border: 1px solid #eee;
        border-radius: 8px;
        background: #2d2d2d;
        color: #f8f8f2;
        padding: 15px;
        font-family: 'Consolas', monospace;
        font-size: 14px;
        line-height: 1.5;
        resize: none;
        margin-top: 10px;
    }
    /* Chat Styles */
    .chat-messages {
        flex: 1;
        overflow-y: auto;
        padding: 20px;
        background: #f8f9fa;
        border-radius: 8px;
        margin-bottom: 15px;
        display: flex;
        flex-direction: column;
        gap: 15px;
    }
    .chat-message {
        padding: 12px 16px;
        border-radius: 12px;
        font-size: 0.95rem;
        max-width: 80%;
    }
    .chat-message.user {
        align-self: flex-end;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }
    .chat-message.assistant,
    .chat-message.system {
        align-self: flex-start;
        background: #f1f3f5;
        color: #333;
    }
    .chat-input-area textarea {
        width: 100%;
        padding: 12px;
        border: 2px solid #ddd;
        border-radius: 6px;
        resize: vertical;
    }
    /* Settings Form Styles */
    .settings-group {
        margin-bottom: 25px;
    }
    .settings-group h3 {
        color: #34495e;
        margin-bottom: 15px;
        font-size: 16px;
        border-bottom: 1px solid #eee;
        padding-bottom: 10px;
    }
    .settings-group label {
        display: block;
        margin-bottom: 8px;
        color: #555;
        font-weight: 500;
    }
    .input-with-hint {
        margin-bottom: 5px;
    }
    .hint-text {
        color: #888;
        font-size: 0.85rem;
        margin-bottom: 15px;
        display: block;
    }
    .form-input {
        width: 100%;
        padding: 12px;
        border: 2px solid #ddd;
        border-radius: 6px;
        transition: 0.3s;
    }
    .form-input:focus {
        border-color: #667eea;
        outline: none;
    }
    /* Utility */
    .breadcrumb {
        background: #ecf0f1;
        padding: 8px;
        border-radius: 4px;
        margin-bottom: 10px;
        font-family: monospace;
        color: #555;
    }
    .btn-icon {
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
</style>
<div class="admin-container">
    <div class="admin-header">
        <div>
            <h1 style="margin:0; font-size:1.8rem;">🎛️ Admin Dashboard</h1>
            <p style="margin:5px 0 0 0; color:#666;">사이트 관리 및 설정 센터</p>
        </div>
    </div>
    <!-- 탭 네비게이션 -->
    <div class="tabs">
        <button class="tab active" onclick="switchTab('links', this)">🔗 링크 관리</button>
        <button class="tab" onclick="switchTab('files', this)">📁 파일 탐색기</button>
        <button class="tab" onclick="switchTab('ai', this)">🤖 AI 어시스턴트</button>
        <button class="tab" onclick="switchTab('backup', this)">🔄 백업</button>
        <button class="tab" onclick="switchTab('settings', this)">⚙️ 설정</button>
    </div>
    <!-- 1. 링크 관리 탭 -->
    <div id="links-tab" class="tab-content active">
        <div id="categories">
            <?php $catIndex = 0;
            foreach ($categories as $catName => $catData): ?>
                <div class="category-section" data-cat-index="<?php echo $catIndex; ?>">
                    <div class="category-header"
                        style="display:flex; justify-content:space-between; margin-bottom:15px; border-bottom:1px solid #eee; padding-bottom:10px;">
                        <input type="text" class="category-name" value="<?php echo htmlspecialchars($catName); ?>"
                            placeholder="카테고리 이름" required>
                        <button type="button" class="btn btn-danger btn-sm" onclick="removeCategory(this)">삭제</button>
                    </div>
                    <div class="subcategories-container">
                        <?php if (isset($catData['subcategories'])):
                            $subIndex = 0;
                            foreach ($catData['subcategories'] as $subCatName => $links): ?>
                                <div class="subcategory-section" data-sub-index="<?php echo $subIndex; ?>">
                                    <div class="subcategory-header"
                                        style="display:flex; justify-content:space-between; margin-bottom:10px;">
                                        <input type="text" class="subcategory-name"
                                            value="<?php echo htmlspecialchars($subCatName); ?>" placeholder="하위 카테고리 이름" required>
                                        <button type="button" class="btn btn-danger btn-sm"
                                            onclick="removeSubcategory(this)">삭제</button>
                                    </div>
                                    <div class="links-container">
                                        <?php foreach ($links as $link): ?>
                                            <div class="link-item">
                                                <input type="text" class="link-name"
                                                    value="<?php echo htmlspecialchars($link['name']); ?>" placeholder="링크 명">
                                                <input type="text" class="link-url"
                                                    value="<?php echo htmlspecialchars($link['url']); ?>" placeholder="URL">
                                                <input type="text" class="link-desc"
                                                    value="<?php echo htmlspecialchars($link['desc']); ?>" placeholder="설명">
                                                
                                                <select class="link-role" style="padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                                                    <?php 
                                                    $currentRole = $link['role'] ?? 'associate'; 
                                                    $roles = [
                                                        'associate' => '⚪ 준회원',
                                                        'user' => '🔵 일반회원', 
                                                        'premium' => '🟡 우수회원',
                                                        'staff' => '🟣 부관리자',
                                                        'admin' => '🔴 관리자'
                                                    ];
                                                    foreach($roles as $key => $label): 
                                                    ?>
                                                        <option value="<?php echo $key; ?>" <?php echo ($currentRole === $key) ? 'selected' : ''; ?>>
                                                            <?php echo $label; ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="button" class="btn btn-danger btn-sm"
                                                    onclick="removeLink(this)">X</button>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline"
                                        style="margin-top:10px; width:100%; border-style:dashed;" onclick="addLink(this)">+ 링크
                                        추가</button>
                                </div>
                                <?php $subIndex++; endforeach; endif; ?>
                    </div>
                    <button type="button" class="btn btn-sm btn-primary" onclick="addSubcategory(this)"
                        style="margin-top:10px;">+ 하위 카테고리 추가</button>
                </div>
                <?php $catIndex++; endforeach; ?>
        </div>
        <div class="actions" style="margin-top:30px; display:flex; gap:10px;">
            <button type="button" class="btn btn-outline" onclick="addCategory()">+ 카테고리 추가</button>
            <button type="button" class="btn btn-primary" onclick="saveLinks()">💾 변경사항 저장</button>
        </div>
    </div>
    <!-- 2. 파일 탐색 탭 -->
    <div id="files-tab" class="tab-content">
        <div class="file-explorer-container">
            <div class="file-browser">
                <h3 style="margin-bottom:15px; display:flex; justify-content:space-between;">
                    Project Files
                    <button class="btn btn-sm btn-outline" onclick="createFolder()">+폴더</button>
                </h3>
                <div id="breadcrumb" class="breadcrumb">/</div>
                <div id="fileList" class="file-list">
                    <div style="padding: 20px; text-align: center; color: #999;">로딩 중...</div>
                </div>
            </div>
            <div class="file-editor">
                <h3 id="editorTitle">📝 파일 편집</h3>
                <div class="editor-toolbar" style="margin-bottom:10px; display:flex; gap:10px;">
                    <div class="form-group" style="margin-bottom:0; flex-grow:1;">
                        <input type="text" id="fileName" class="form-control" placeholder="파일명">
                    </div>
                    <button class="btn btn-success" id="saveBtn" onclick="saveFile()">Save</button>
                    <button class="btn btn-outline" onclick="clearEditor()">Clear</button>
                </div>
                <input type="hidden" id="selectedPath" value="/">
                <input type="hidden" id="editingFilePath" value="">
                <textarea id="fileCode" placeholder="코드를 작성하세요..."></textarea>
            </div>
        </div>
    </div>
    <!-- 3. AI 탭 -->
    <div id="ai-tab" class="tab-content">
        <div class="ai-assistant-container">
            <div class="ai-file-selector">
                <h3>📂 파일 선택</h3>
                <div id="aiFileList" class="ai-file-list">
                    <div style="padding: 20px; text-align: center; color: #999;">로딩 중...</div>
                </div>
            </div>
            <div class="ai-workspace">
                <div class="ai-chat-panel">
                    <h3>
                        🤖 AI 코드 어시스턴트
                        <button class="btn btn-sm btn-danger" onclick="clearAIChat()">초기화</button>
                    </h3>
                    <div id="aiChatMessages" class="chat-messages">
                        <div class="chat-message system">
                            <strong>💡 환영합니다!</strong>
                            왼쪽에서 파일을 선택하거나, 새로운 기능을 요청하세요!
                        </div>
                    </div>
                    <div class="chat-input-area">
                        <textarea id="aiChatPrompt" placeholder="AI에게 요청할 내용을 입력하세요..."></textarea>
                        <div class="chat-buttons" style="margin-top:10px;">
                            <button id="aiSendBtn" class="btn btn-primary" onclick="sendAIMessage()"
                                style="width:100%;">🚀 질문하기</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- 4. 백업 탭 -->
    <div id="backup-tab" class="tab-content">
        <div class="category-section">
            <h3>시스템 백업</h3>
            <iframe src="backup_manager.php" style="width: 100%; height: 600px; border: none;"></iframe>
        </div>
    </div>
    <!-- 5. 설정 탭 -->
    <div id="settings-tab" class="tab-content">
        <div class="settings-container">
            <h2 style="margin-bottom:20px; color:#2c3e50;">⚙️ 시스템 설정 변경</h2>
            <div class="settings-group">
                <h3>🗄️ 데이터베이스 설정</h3>
                <label>호스트</label>
                <input type="text" id="setting-db-host" class="form-input"
                    value="<?php echo htmlspecialchars($db_host); ?>" placeholder="mysql57db.hosting.kr">
                <label>데이터베이스 이름</label>
                <input type="text" id="setting-db-name" class="form-input"
                    value="<?php echo htmlspecialchars($db_name); ?>" placeholder="your_database">
                <label>사용자명</label>
                <input type="text" id="setting-db-user" class="form-input"
                    value="<?php echo htmlspecialchars($db_user); ?>" placeholder="your_username">
                <label>비밀번호</label>
                <input type="password" id="setting-db-pass" class="form-input"
                    value="<?php echo htmlspecialchars($db_pass); ?>" placeholder="비밀번호">
            </div>
            <div class="settings-group">
                <h3>🤖 AI API 설정</h3>
                <label>기본 AI 모델 선택</label>
                <select id="setting-default-ai" class="form-input" style="margin-bottom:15px;">
                    <option value="claude" <?php echo ($default_ai === 'claude') ? 'selected' : ''; ?>>Claude (Anthropic)
                    </option>
                    <option value="gemini" <?php echo ($default_ai === 'gemini') ? 'selected' : ''; ?>>Gemini (Google)
                    </option>
                    <option value="openai" <?php echo ($default_ai === 'openai') ? 'selected' : ''; ?>>ChatGPT (OpenAI)
                    </option>
                </select>
                <label>Claude API 키</label>
                <input type="password" id="setting-claude-key" class="form-input input-with-hint"
                    value="<?php echo htmlspecialchars($claude_key); ?>" placeholder="sk-ant-api03-...">
                <small class="hint-text">https://console.anthropic.com 에서 발급</small>
                <label>Gemini API 키</label>
                <input type="password" id="setting-gemini-key" class="form-input input-with-hint"
                    value="<?php echo htmlspecialchars($gemini_key); ?>" placeholder="AIza...">
                <small class="hint-text">https://aistudio.google.com/apikey 에서 발급</small>
                <label>OpenAI API 키</label>
                <input type="password" id="setting-openai-key" class="form-input input-with-hint"
                    value="<?php echo htmlspecialchars($openai_key); ?>" placeholder="sk-proj-...">
                <small class="hint-text">https://platform.openai.com/api-keys 에서 발급</small>
            </div>
            <div class="settings-group" style="margin-top: 30px; border-top: 1px solid #eee; padding-top: 20px;">
                <h3>🌐 원격 서버 설정 (HTTP Bridge)</h3>
                <p class="hint-text">FTP 대신 server-bridge.php를 통해 서버 파일을 직접 관리합니다. (파일 탐색기가 서버를 봅니다)</p>
                <label>서버 에이전트 URL</label>
                <input type="text" id="setting-remote-url" class="form-input input-with-hint"
                    value="<?php echo htmlspecialchars($remote_url); ?>"
                    placeholder="http://your-site.com/server-bridge.php">
                <label>보안 키 (Secret Key)</label>
                <input type="password" id="setting-remote-key" class="form-input"
                    value="<?php echo htmlspecialchars($remote_secret); ?>" placeholder="server-bridge.php의 키와 일치해야 함">
            </div>
            <div
                style="display:flex; justify-content:flex-end; gap:10px; margin-top:30px; border-top:2px solid #eee; padding-top:20px;">
                <button class="btn btn-primary" onclick="saveSettings()" style="padding:12px 30px; font-size:1.1rem;">💾
                    설정 저장하기</button>
            </div>
        </div>
    </div>
    <div id="message-container" style="position:fixed; top:20px; right:20px; z-index:9999;"></div>
</div>
<!-- Cache Busting for JS -->
<script src="../assets/js/admin-script.js?v=<?php echo time(); ?>"></script>
</body>
</html>