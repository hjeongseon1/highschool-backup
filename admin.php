<?php
// admin.php - 관리자 메인 페이지
require_once 'auth.php';
requireAuth();
require_once 'config.php';

// 임시 데이터
$categories = $categories ?? [
    '기본 카테고리' => [
        'subcategories' => [
            '주요 링크' => [
                ['name' => '대시보드', 'url' => '/admin.php', 'desc' => '관리자 메인'],
                ['name' => '홈페이지', 'url' => '/', 'desc' => '사이트 보기']
            ]
        ]
    ]
];
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CraftBox 관리자</title>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+KR:wght@300;400;500;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Noto Sans KR', sans-serif; background: #f4f7f9; }
        .container { max-width: 1400px; margin: 0 auto; padding: 20px; }
        
        .header { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            margin-bottom: 30px;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .header h1 { color: #2c3e50; font-size: 26px; }
        
        .header-buttons {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        /* 모든 헤더 버튼 통일 스타일 */
        .header-buttons button,
        .header-buttons a {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 500;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            color: white;
            line-height: 1;
        }
        
        .settings-btn {
            background: #3498db;
        }
        .settings-btn:hover {
            background: #2980b9;
        }
        
        .view-site-btn {
            background: #95a5a6;
        }
        .view-site-btn:hover {
            background: #7f8c8d;
        }
        
        .logout-btn {
            background: #e74c3c;
        }
        .logout-btn:hover {
            background: #c0392b;
        }
        
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        .tab {
            padding: 12px 24px;
            background: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .tab.active {
            background: #3498db;
            color: white;
        }
        
        .tab-content {
            display: none;
        }
        .tab-content.active {
            display: block;
        }
        
        .btn { 
            padding: 10px 20px; 
            background: #3498db; 
            color: white; 
            border: none; 
            border-radius: 4px; 
            cursor: pointer; 
            text-decoration: none; 
            display: inline-block;
            font-size: 14px;
            transition: background 0.3s;
        }
        .btn:hover { background: #2980b9; }
        .btn-danger { background: #e74c3c; }
        .btn-danger:hover { background: #c0392b; }
        .btn-success { background: #27ae60; }
        .btn-success:hover { background: #229954; }
        .btn-small { padding: 6px 12px; font-size: 12px; }
        
        .message { 
            padding: 15px; 
            margin-bottom: 20px; 
            border-radius: 4px; 
            animation: slideIn 0.3s;
        }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        
        .category-section { 
            background: white; 
            margin-bottom: 20px; 
            padding: 25px; 
            border-radius: 8px; 
            box-shadow: 0 2px 4px rgba(0,0,0,0.1); 
        }
        .category-header { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #ecf0f1;
        }
        .category-header input { 
            font-size: 18px; 
            font-weight: bold; 
            border: 2px solid #3498db; 
            padding: 10px; 
            border-radius: 4px; 
            flex: 1; 
            margin-right: 10px; 
        }
        
        .subcategory-section {
            margin-left: 20px;
            margin-bottom: 15px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 6px;
            border-left: 4px solid #95a5a6;
        }
        
        .subcategory-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .subcategory-header input {
            font-size: 16px;
            font-weight: bold;
            border: 2px solid #95a5a6;
            padding: 8px;
            border-radius: 4px;
            flex: 1;
            margin-right: 10px;
        }
        
        .link-item { 
            background: white; 
            padding: 15px; 
            margin-bottom: 10px; 
            border-radius: 4px; 
            border-left: 3px solid #3498db; 
        }
        .link-item input, .link-item textarea { 
            width: 100%; 
            padding: 8px; 
            margin: 6px 0; 
            border: 1px solid #ddd; 
            border-radius: 4px;
            font-size: 14px;
        }
        .link-item label { 
            font-weight: bold; 
            color: #555; 
            display: block; 
            margin-top: 8px; 
        }
        .link-item label:first-child { margin-top: 0; }
        
        .file-explorer-container {
            display: grid;
            grid-template-columns: 250px 1fr;
            gap: 20px;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            min-height: 600px;
        }
        
        .file-browser {
            border-right: 2px solid #ecf0f1;
            padding-right: 15px;
            overflow-y: auto;
        }
        
        .file-browser h3 {
            margin-bottom: 15px;
            color: #2c3e50;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .breadcrumb {
            background: #ecf0f1;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 10px;
            font-size: 14px;
            color: #555;
            font-family: monospace;
        }
        
        .file-list {
            max-height: 500px;
            overflow-y: auto;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        
        .file-item, .folder-item {
            padding: 12px;
            border-bottom: 1px solid #ecf0f1;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: background 0.2s;
        }
        
        .file-item:hover, .folder-item:hover {
            background: #f8f9fa;
        }
        
        .folder-item {
            background: #e8f4f8;
            font-weight: bold;
        }
        
        .folder-item.selected, .file-item.selected {
            background: #3498db;
            color: white;
        }
        
        .file-icon, .folder-icon {
            font-size: 20px;
        }
        
        .file-editor {
            display: flex;
            flex-direction: column;
            overflow-y: auto;
        }
        
        .file-editor h3 {
            margin-bottom: 15px;
            color: #2c3e50;
        }
        
        .editor-toolbar {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #555;
        }
        
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        
        .form-group textarea {
            width: 100%;
            min-height: 400px;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-family: 'Consolas', 'Monaco', monospace;
            font-size: 13px;
            line-height: 1.5;
            resize: vertical;
        }
        
        .ai-assistant-container {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 20px;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            min-height: 600px;
        }
        
        .ai-file-selector {
            border-right: 2px solid #ecf0f1;
            padding-right: 15px;
        }
        
        .ai-file-selector h3 {
            margin-bottom: 15px;
            color: #2c3e50;
        }
        
        .ai-file-list {
            max-height: 500px;
            overflow-y: auto;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        
        .ai-file-item {
            padding: 12px;
            border-bottom: 1px solid #ecf0f1;
            cursor: pointer;
            transition: background 0.2s;
        }
        
        .ai-file-item:hover {
            background: #f8f9fa;
        }

        .ai-file-item.selected {
            background: #e3f2fd;
            border-left: 4px solid #2196f3;
            padding-left: 8px;
        }
        
        .ai-workspace {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .ai-chat-panel {
            display: flex;
            flex-direction: column;
            overflow: hidden;
            flex-grow: 1;
        }
        
        .ai-chat-panel h3 {
            margin-bottom: 15px;
            color: #2c3e50;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 15px;
            min-height: 400px;
            max-height: 600px;
        }
        
        .chat-message {
            margin-bottom: 20px;
            padding: 15px;
            border-radius: 8px;
            animation: fadeIn 0.3s;
        }
        
        .chat-message.user {
            background: #e3f2fd;
            border-left: 4px solid #2196f3;
        }
        
        .chat-message.assistant {
            background: #f1f8e9;
            border-left: 4px solid #8bc34a;
        }
        
        .chat-message.system {
            background: #fff3e0;
            border-left: 4px solid #ff9800;
            font-size: 14px;
        }
        
        .chat-message strong {
            display: block;
            margin-bottom: 8px;
            font-size: 13px;
            color: #666;
        }
        
        .file-preview {
            margin: 15px 0;
            padding: 15px;
            background: white;
            border: 2px solid #3498db;
            border-radius: 8px;
        }
        
        .file-preview-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #ecf0f1;
        }
        
        .file-preview-code {
            background: #2d2d2d;
            color: #f8f8f2;
            padding: 15px;
            border-radius: 6px;
            overflow-x: auto;
            font-size: 13px;
            font-family: 'Consolas', 'Monaco', monospace;
            max-height: 300px;
            overflow-y: auto;
        }
        
        .chat-input-area {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .chat-input-area textarea {
            width: 100%;
            min-height: 100px;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 6px;
            font-size: 15px;
            resize: vertical;
        }
        
        .chat-buttons {
            display: flex;
            gap: 10px;
        }
        
        .btn-ai {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-size: 15px;
            padding: 12px 24px;
        }
        
        .btn-ai:hover {
            background: linear-gradient(135deg, #5568d3 0%, #63408b 100%);
        }
        
        .approval-card {
            margin: 20px 0;
            padding: 20px;
            background: #fff3cd;
            border: 2px solid #ffc107;
            border-radius: 8px;
            animation: slideIn 0.5s;
        }
        
        .approval-code {
            background: #2d2d2d;
            color: #f8f8f2;
            padding: 15px;
            border-radius: 6px;
            overflow-x: auto;
            font-size: 13px;
            font-family: 'Consolas', 'Monaco', monospace;
            max-height: 300px;
            overflow-y: auto;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .actions { 
            margin-top: 30px; 
            display: flex; 
            gap: 10px; 
            flex-wrap: wrap;
        }
        
        @keyframes slideIn {
            from { transform: translateY(-20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        /* 설정 모달 */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }
        .modal.active {
            display: flex;
        }
        .modal-content {
            background: white;
            border-radius: 12px;
            padding: 30px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            animation: modalSlide 0.3s;
        }
        @keyframes modalSlide {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #ecf0f1;
        }
        .modal-header h2 {
            color: #2c3e50;
            font-size: 24px;
        }
        .modal-close {
            background: none;
            border: none;
            font-size: 28px;
            cursor: pointer;
            color: #7f8c8d;
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.3s;
        }
        .modal-close:hover {
            background: #ecf0f1;
            color: #2c3e50;
        }
        .settings-group {
            margin-bottom: 25px;
        }
        .settings-group h3 {
            color: #34495e;
            margin-bottom: 15px;
            font-size: 16px;
        }
        .settings-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
            font-size: 14px;
        }
        .settings-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            transition: border 0.3s;
        }
        .settings-group input:focus {
            outline: none;
            border-color: #3498db;
        }
        .modal-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #ecf0f1;
        }
        .modal-actions button {
            padding: 12px 24px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
            transition: all 0.3s;
        }
        .btn-save {
            background: #27ae60;
            color: white;
        }
        .btn-save:hover {
            background: #229954;
        }
        .btn-cancel {
            background: #95a5a6;
            color: white;
        }
        .btn-cancel:hover {
            background: #7f8c8d;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🛠️ CraftBox 관리자</h1>
            <div class="header-buttons">
                <a href="index.php" class="view-site-btn" target="_blank">👁️ 사이트 보기</a>
                <button class="settings-btn" onclick="openSettings()">⚙️ 설정</button>
                <a href="admin-handler.php?logout=1" class="logout-btn">🚪 로그아웃</a>
            </div>
        </div>

        <div id="message-container"></div>

        <div class="tabs">
            <button class="tab active" onclick="switchTab('links')">📋 링크 관리</button>
            <button class="tab" onclick="switchTab('files')">📁 파일 관리</button>
            <button class="tab" onclick="switchTab('ai')">🤖 AI 코드 어시스턴트</button>
            <button class="tab" onclick="switchTab('backup')">🔄 백업 관리</button>
        </div>

        <div id="links-tab" class="tab-content active">
            <div id="categories">
                <?php 
                $catIndex = 0;
                foreach ($categories as $catName => $catData): 
                ?>
                <div class="category-section" data-cat-index="<?php echo $catIndex; ?>">
                    <div class="category-header">
                        <input type="text" class="category-name" value="<?php echo htmlspecialchars($catName); ?>" placeholder="카테고리 이름" required>
                        <button type="button" class="btn btn-danger btn-small" onclick="removeCategory(this)">카테고리 삭제</button>
                    </div>
                    
                    <div class="subcategories-container">
                        <?php 
                        if (isset($catData['subcategories'])):
                            $subIndex = 0;
                            foreach ($catData['subcategories'] as $subCatName => $links): 
                        ?>
                        <div class="subcategory-section" data-sub-index="<?php echo $subIndex; ?>">
                            <div class="subcategory-header">
                                <input type="text" class="subcategory-name" value="<?php echo htmlspecialchars($subCatName); ?>" placeholder="하위 카테고리 이름" required>
                                <button type="button" class="btn btn-danger btn-small" onclick="removeSubcategory(this)">하위 카테고리 삭제</button>
                            </div>
                            
                            <div class="links-container">
                                <?php foreach ($links as $link): ?>
                                <div class="link-item">
                                    <label>링크 이름</label>
                                    <input type="text" class="link-name" value="<?php echo htmlspecialchars($link['name']); ?>" placeholder="예: 시간표 관리" required>
                                    
                                    <label>URL</label>
                                    <input type="text" class="link-url" value="<?php echo htmlspecialchars($link['url']); ?>" placeholder="예: /schedule/index.php" required>
                                    
                                    <label>설명</label>
                                    <input type="text" class="link-desc" value="<?php echo htmlspecialchars($link['desc']); ?>" placeholder="간단한 설명">
                                    
                                    <button type="button" class="btn btn-danger btn-small" style="margin-top: 10px;" onclick="removeLink(this)">링크 삭제</button>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" class="btn btn-small" onclick="addLink(this)">+ 링크 추가</button>
                        </div>
                        <?php 
                            $subIndex++;
                            endforeach;
                        endif;
                        ?>
                    </div>
                    
                    <button type="button" class="btn btn-small" onclick="addSubcategory(this)" style="margin-top: 10px;">+ 하위 카테고리 추가</button>
                </div>
                <?php 
                $catIndex++;
                endforeach; 
                ?>
            </div>

            <div class="actions">
                <button type="button" class="btn" onclick="addCategory()">+ 카테고리 추가</button>
                <button type="button" class="btn btn-success" onclick="saveLinks()">💾 저장하기</button>
            </div>
        </div>

        <div id="files-tab" class="tab-content">
            <div class="file-explorer-container">
                <div class="file-browser">
                    <h3>
                        📂 파일 탐색기
                        <button class="btn btn-small" onclick="createFolder()">+ 폴더</button>
                    </h3>
                    <div class="breadcrumb" id="breadcrumb">/</div>
                    <div class="file-list" id="fileList">
                        <div style="padding: 20px; text-align: center; color: #999;">로딩 중...</div>
                    </div>
                </div>
                
                <div class="file-editor">
                    <h3 id="editorTitle">📝 파일 생성</h3>
                    <div class="editor-toolbar">
                        <button class="btn btn-success" id="saveBtn" onclick="saveFile()">🚀 파일 생성하기</button>
                        <button class="btn" onclick="clearEditor()">🔄 초기화</button>
                    </div>
                    
                    <div class="form-group">
                        <label>선택된 경로</label>
                        <input type="text" id="selectedPath" value="/" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label>파일명 *</label>
                        <input type="text" id="fileName" placeholder="예: schedule.php">
                    </div>
                    
                    <div class="form-group">
                        <label>코드 *</label>
                        <textarea id="fileCode" placeholder="여기에 코드를 붙여넣으세요..."></textarea>
                    </div>
                    
                    <input type="hidden" id="editingFilePath" value="">
                </div>
            </div>
        </div>

        <div id="ai-tab" class="tab-content">
            <div class="ai-assistant-container">
                <div class="ai-file-selector">
                    <h3>📂 파일 선택</h3>
                    <div class="ai-file-list" id="aiFileList">
                        <div style="padding: 20px; text-align: center; color: #999;">로딩 중...</div>
                    </div>
                </div>
                
                <div class="ai-workspace">
                    <div class="ai-chat-panel">
                        <h3>
                            🤖 AI 코드 어시스턴트
                            <button class="btn btn-small btn-danger" onclick="clearAIChat()">대화 초기화</button>
                        </h3>
                        
                        <div class="chat-messages" id="aiChatMessages">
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
                        </div>
                        
                        <div class="chat-input-area">
                            <textarea id="aiChatPrompt" placeholder="AI에게 요청할 내용을 입력하세요... (Shift+Enter로 전송)"></textarea>
                            <div class="chat-buttons">
                                <button class="btn btn-ai" onclick="sendAIMessage()" id="aiSendBtn">
                                    🚀 AI에게 요청
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="backup-tab" class="tab-content">
            <iframe src="backup_manager.php" style="width: 100%; height: 800px; border: none; border-radius: 8px;"></iframe>
        </div>
    </div>

    <!-- 설정 모달 -->
    <div id="settingsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>⚙️ 시스템 설정</h2>
                <button class="modal-close" onclick="closeSettings()">×</button>
            </div>
            
            <div class="settings-group">
                <h3>🗄️ 데이터베이스 설정</h3>
                <label>호스트</label>
                <input type="text" id="setting-db-host" placeholder="mysql57db.hosting.kr">
                
                <label>데이터베이스 이름</label>
                <input type="text" id="setting-db-name" placeholder="your_database">
                
                <label>사용자명</label>
                <input type="text" id="setting-db-user" placeholder="your_username">
                
                <label>비밀번호</label>
                <input type="password" id="setting-db-pass" placeholder="비밀번호">
            </div>
            
            <div class="settings-group">
                <h3>🤖 AI API 설정</h3>
                
                <label>기본 AI 선택</label>
                <select id="setting-default-ai" style="width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 6px; font-size: 14px; margin-bottom: 15px;">
                    <option value="claude">Claude (Anthropic)</option>
                    <option value="gemini">Gemini (Google)</option>
                    <option value="openai">ChatGPT (OpenAI)</option>
                </select>
                
                <label>Claude API 키</label>
                <input type="password" id="setting-claude-key" placeholder="sk-ant-api03-...">
                <small style="color: #7f8c8d; margin-top: 5px; margin-bottom: 15px; display: block;">
                    https://console.anthropic.com
                </small>
                
                <label>Gemini API 키</label>
                <input type="password" id="setting-gemini-key" placeholder="AIza...">
                <small style="color: #7f8c8d; margin-top: 5px; margin-bottom: 15px; display: block;">
                    https://aistudio.google.com/apikey
                </small>
                
                <label>OpenAI API 키</label>
                <input type="password" id="setting-openai-key" placeholder="sk-proj-...">
                <small style="color: #7f8c8d; margin-top: 5px; display: block;">
                    https://platform.openai.com/api-keys
                </small>
            </div>
            
            <div class="modal-actions">
                <button class="btn-cancel" onclick="closeSettings()">취소</button>
                <button class="btn-save" onclick="saveSettings()">💾 저장</button>
            </div>
        </div>
    </div>

    <script src="admin-script.js"></script>
</body>
</html>