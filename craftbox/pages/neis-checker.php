<?php
// pages/neis-checker.php
$rel_path = '../';
require_once $rel_path . 'includes/header.php';
?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" as="style" crossorigin
    href="https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.8/dist/web/static/pretendard.css" />
<style>
    body {
        background-color: #f5f7fb;
        font-family: 'Pretendard', sans-serif;
        overflow: hidden;
    }
    /* 전체 레이아웃 (헤더 높이 제외하고 꽉 차게) */
    .main-container {
        height: calc(100vh - 60px);
        display: flex;
        gap: 20px;
        padding: 20px;
        box-sizing: border-box;
    }
    .editor-section {
        flex: 7;
        display: flex;
        flex-direction: column;
        background: white;
        border-radius: 12px;
        box-shadow: 0 2px 12px rgba(0, 0, 0, 0.05);
        border: 1px solid #e2e8f0;
        overflow: hidden;
    }
    .sidebar-section {
        flex: 3;
        display: flex;
        flex-direction: column;
        background: white;
        border-radius: 12px;
        box-shadow: 0 2px 12px rgba(0, 0, 0, 0.05);
        border: 1px solid #e2e8f0;
        overflow: hidden;
    }
    /* 에디터 영역 */
    .editor-body {
        flex-grow: 1;
        overflow-y: auto;
        position: relative;
        padding: 0;
    }
    .cell-editor {
        padding: 12px;
        outline: none;
        line-height: 1.6;
        color: #333;
        min-height: 40px;
    }
    .cell-editor:focus {
        background-color: #f8fafc;
    }
    /* 하이라이트 스타일 */
    .mark-ban {
        background-color: #fee2e2;
        color: #b91c1c;
        border-bottom: 2px solid #ef4444;
        cursor: pointer;
    }
    .mark-replace {
        background-color: #fef9c3;
        color: #854d0e;
        border-bottom: 2px solid #eab308;
        cursor: pointer;
    }
    .mark-typo {
        background-color: #d1e7dd;
        color: #0f5132;
        border-bottom: 2px solid #198754;
        cursor: pointer;
    }
    /* 사이드바 이슈 카드 */
    .issue-list {
        overflow-y: auto;
        flex-grow: 1;
        padding: 15px;
        background-color: #f8fafc;
    }
    .issue-card {
        padding: 15px;
        margin-bottom: 10px;
        border-radius: 8px;
        background: white;
        border: 1px solid #e2e8f0;
        transition: 0.2s;
        position: relative;
    }
    .issue-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
    }
    .issue-card.type-ban {
        border-left: 4px solid #ef4444;
    }
    .issue-card.type-replace {
        border-left: 4px solid #eab308;
    }
    /* 오버레이 (붙여넣기 안내) */
    #pasteOverlay {
        position: absolute;
        inset: 0;
        background: white;
        z-index: 10;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }
</style>
<div class="main-container">
    <div class="editor-section">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-white sticky-top">
            <h5 class="fw-bold mb-0"><i class="fas fa-edit text-primary me-2"></i>생기부 내용 작성</h5>
            <div>
                <button class="btn btn-outline-secondary btn-sm me-1" onclick="resetAll()">
                    <i class="fas fa-trash-alt"></i> 초기화
                </button>
                <button class="btn btn-success btn-sm" onclick="exportExcel()">
                    <i class="fas fa-file-excel"></i> 엑셀 복사
                </button>
            </div>
        </div>
        <div class="editor-body">
            <div id="pasteOverlay" onclick="document.getElementById('hiddenClip').focus()">
                <div class="text-center text-muted">
                    <i class="fas fa-paste fa-3x mb-3 opacity-50"></i>
                    <h4>여기를 클릭하고 붙여넣기 (Ctrl+V)</h4>
                    <p>엑셀에서 [이름]과 [내용]을 복사해서 붙여넣으세요.</p>
                </div>
                <textarea id="hiddenClip" style="opacity:0; position:fixed; top:-9999px"></textarea>
            </div>
            <table class="table table-bordered mb-0" id="mainTable" style="display:none; table-layout: fixed;">
                <colgroup>
                    <col style="width:50px">
                    <col style="width:100px">
                    <col>
                </colgroup>
                <thead class="bg-light sticky-top">
                    <tr>
                        <th class="text-center">No</th>
                        <th class="text-center">이름</th>
                        <th class="ps-3">내용</th>
                    </tr>
                </thead>
                <tbody id="tableBody"></tbody>
            </table>
        </div>
    </div>
    <div class="sidebar-section">
        <div class="p-3 border-bottom bg-white">
            <div class="d-grid">
                <button id="btnCheck" class="btn btn-primary fw-bold py-2" onclick="runApiCheck()">
                    <i class="fas fa-search me-2"></i>AI 금지어 검사 실행
                </button>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-3">
                <span class="text-secondary small">검출 내역</span>
                <span id="issueCount" class="badge bg-danger rounded-pill">0건</span>
            </div>
        </div>
        <div id="issueList" class="issue-list">
            <div class="text-center text-muted mt-5">
                <i class="fas fa-robot fa-2x mb-3 opacity-25"></i>
                <p class="small">내용을 입력하고<br>[검사 실행] 버튼을 눌러주세요.</p>
            </div>
        </div>
    </div>
</div>
<div id="loadingSpinner" class="position-fixed top-50 start-50 translate-middle text-center d-none shadow-lg" 
    style="z-index: 9999; background: white; padding: 30px; border-radius: 16px; min-width: 320px; border: 1px solid #e9ecef;">
    <div class="spinner-border text-primary mb-3" role="status" style="width: 3rem; height: 3rem;"></div>
    <h5 class="fw-bold mb-3 text-dark">AI 정밀 분석 중...</h5>
    <div class="progress mb-2" style="height: 20px; background-color: #e9ecef;">
        <div id="progressAmount" class="progress-bar progress-bar-striped progress-bar-animated bg-primary" role="progressbar" style="width: 0%">0%</div>
    </div>
    <p id="progressText" class="text-muted small mb-0 fw-bold">데이터분석 엔진 가동...</p>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // ==========================================
    // 1. 붙여넣기 및 렌더링
    // ==========================================
    document.getElementById('hiddenClip').addEventListener('paste', (e) => {
        e.preventDefault();
        const text = (e.clipboardData || window.clipboardData).getData('text');
        if (text.trim()) renderEditor(text);
    });
    function renderEditor(text) {
        const rows = text.split(/\r\n|\n|\r/).filter(row => row.trim());
        const tbody = document.getElementById('tableBody');
        tbody.innerHTML = '';
        rows.forEach((row, idx) => {
            const cols = row.split('\t');
            const name = cols.length > 1 ? cols[0] : '-';
            const content = cols.length > 1 ? cols.slice(1).join(' ') : cols[0];
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td class="text-center bg-light align-middle">${idx + 1}</td>
                <td class="fw-bold text-center align-middle">${name}</td>
                <td class="p-0"><div class="cell-editor" contenteditable="true" id="editor-${idx}">${escapeHtml(content)}</div></td>
            `;
            tbody.appendChild(tr);
        });
        document.getElementById('pasteOverlay').style.display = 'none';
        document.getElementById('mainTable').style.display = 'table';
    }
    // ==========================================
    // 2. [핵심] API 호출 및 검사 실행
    // ==========================================
    // ==========================================
    // 2. [핵심] API 호출 및 검사 실행 (Batch Processing)
    // ==========================================
    async function runApiCheck() {
        const editors = document.querySelectorAll('.cell-editor');
        if (editors.length === 0) {
            alert('검사할 내용이 없습니다. 먼저 내용을 붙여넣어주세요.');
            return;
        }
        // 로딩 UI 설정
        const btn = document.getElementById('btnCheck');
        const spinner = document.getElementById('loadingSpinner');
        const pBar = document.getElementById('progressAmount');
        const pText = document.getElementById('progressText');
        btn.disabled = true;
        spinner.classList.remove('d-none');
        pBar.style.width = '0%';
        pBar.innerText = '0%';
        pText.innerText = '검사 준비 중...';
        // 배치 설정 (한 번에 5명씩)
        const BATCH_SIZE = 5;
        const rows = Array.from(editors);
        const totalRows = rows.length;
        let allMatches = [];
        let processedCount = 0;
        try {
            for (let i = 0; i < totalRows; i += BATCH_SIZE) {
                const chunk = rows.slice(i, i + BATCH_SIZE);
                const chunkText = chunk.map(e => e.innerText).join('\n'); // 텍스트만 추출해서 전송
                
                // UI 업데이트
                pText.innerText = `${i + 1} ~ ${Math.min(i + BATCH_SIZE, totalRows)}명째 분석 진행 중...`;
                const response = await fetch('../api/check-neis-compliance.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ text: chunkText })
                });
                if (!response.ok) throw new Error('서버 응답 오류');
                const data = await response.json();
                if (data.success && data.matches) {
                    allMatches = [...allMatches, ...data.matches];
                }
                // 진행률 업데이트
                processedCount += chunk.length;
                const percent = Math.round((processedCount / totalRows) * 100);
                pBar.style.width = `${percent}%`;
                pBar.innerText = `${percent}%`;
            }
            // 결과 처리
            pText.innerText = '최종 결과 정리 중...';
            // 약간의 딜레이 후 렌더링
            await new Promise(r => setTimeout(r, 300));
            highlightIssues(allMatches); // 전체 매칭 적용
            renderSidebar(allMatches);   // 사이드바 업데이트
        } catch (error) {
            console.error(error);
            alert('검사 중 통신 오류가 발생했습니다.');
        } finally {
            btn.disabled = false;
            setTimeout(() => { spinner.classList.add('d-none'); }, 500);
        }
    }
    // ==========================================
    // 3. 결과 표시 (하이라이트 & 사이드바)
    // ==========================================
    function highlightIssues(matches) {
        const editors = document.querySelectorAll('.cell-editor');
        // 1. 먼저 모든 하이라이트 제거(초기화)
        editors.forEach(ed => ed.innerText = ed.innerText);
        // 2. 키워드별로 맵핑 (중복 처리 방지)
        const matchMap = new Map();
        matches.forEach(m => matchMap.set(m.keyword, m.type));
        // 3. 각 에디터 순회하며 마킹
        editors.forEach(editor => {
            let html = escapeHtml(editor.innerText);
            matchMap.forEach((type, keyword) => {
                const regex = new RegExp(keyword.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'g');
                html = html.replace(regex, `<span class="mark-${type}">${keyword}</span>`);
            });
            editor.innerHTML = html;
        });
    }
    function renderSidebar(matches) {
        const container = document.getElementById('issueList');
        document.getElementById('issueCount').innerText = matches.length + '건';
        container.innerHTML = '';
        if (matches.length === 0) {
            container.innerHTML = `<div class="text-center text-success mt-5"><i class="fas fa-check-circle fa-3x mb-3"></i><br>검출된 금지어가 없습니다.</div>`;
            return;
        }
        // Grouping
        const groups = {
            ban: { title: '🚫 기재 불가 (삭제 필)', items: [], headerClass: 'text-danger border-danger' },
            replace: { title: '⚠️ 기재 유의 (순화)', items: [], headerClass: 'text-warning border-warning' },
            typo: { title: '✅ 오타 / 맞춤법', items: [], headerClass: 'text-success border-success' }
        };
        matches.forEach(m => {
            if (groups[m.type]) groups[m.type].items.push(m);
            else groups['replace'].items.push(m); // Fallback
        });
        // Render Groups
        Object.keys(groups).forEach(key => {
            const group = groups[key];
            if (group.items.length === 0) return;
            const section = document.createElement('div');
            section.className = 'mb-4';
            section.innerHTML = `<h6 class="fw-bold px-2 mb-2 ${group.headerClass} border-bottom pb-2" style="border-bottom-width: 2px !important;">${group.title} <span class="badge bg-secondary rounded-pill ms-1">${group.items.length}</span></h6>`;
            group.items.forEach(m => {
                const div = document.createElement('div');
                div.className = `issue-card type-${m.type}`;
                div.style.cursor = 'pointer';
                div.onclick = () => scrollToKeyword(m.keyword);
                div.innerHTML = `
                    <div class="d-flex justify-content-between mb-1">
                        <span class="badge bg-secondary bg-opacity-10 text-secondary">${m.category || '기재유의'}</span>
                        <i class="fas fa-search-location text-secondary opacity-50"></i>
                    </div>
                    <h5 class="fw-bold my-1 text-break">'${m.keyword}'</h5>
                    <p class="small text-secondary mb-0">${m.message}</p>
                    ${m.replacement ? `<div class="mt-2 text-primary small"><i class="fas fa-arrow-right me-1"></i>추천: <strong>${m.replacement}</strong></div>` : ''}
                `;
                section.appendChild(div);
            });
            container.appendChild(section);
        });
    }
    function scrollToKeyword(keyword) {
        // Highlighted spans have classes like mark-ban, mark-replace
        const spans = document.querySelectorAll('span[class^="mark-"]');
        let target = null;
        for (let span of spans) {
            // Check for exact match or substring match if safer
            if (span.innerText === keyword) {
                target = span;
                break;
            }
        }
        if (target) {
            target.scrollIntoView({ behavior: 'smooth', block: 'center' });
            // Visual Cue (Flash)
            target.style.transition = 'all 0.3s cubic-bezier(0.68, -0.55, 0.27, 1.55)'; // Bouncy
            const originalTransform = target.style.transform;
            const originalColor = target.style.backgroundColor;
            const originalZ = target.style.zIndex;
            // Scale up and change color temporarily
            target.style.transform = 'scale(1.8)';
            target.style.zIndex = '1000';
            target.style.position = 'relative';
            target.style.boxShadow = '0 0 15px rgba(0,0,0,0.3)';
            target.style.borderRadius = '4px';
            setTimeout(() => {
                target.style.transform = originalTransform || 'scale(1)';
                target.style.zIndex = originalZ || 'auto';
                target.style.position = 'static';
                target.style.boxShadow = 'none';
                target.style.borderRadius = '0';
            }, 1000);
        } else {
            // Fallback if text changed or removed
            alert('화면에서 해당 단어를 찾을 수 없습니다.');
        }
    }
    // ==========================================
    // 4. 유틸리티 (수정, 초기화, 엑셀)
    // ==========================================
    window.fixText = function (oldWord, newWord) {
        const editors = document.querySelectorAll('.cell-editor');
        editors.forEach(editor => {
            if (editor.innerText.includes(oldWord)) {
                // 단순 텍스트 치환 (태그 제거됨 - 재검사 필요)
                editor.innerText = editor.innerText.replaceAll(oldWord, newWord);
            }
        });
        // 변경 후 자동 재검사 (선택사항)
        runApiCheck();
    };
    function escapeHtml(text) {
        if (!text) return '';
        return text.replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
    }
    function resetAll() {
        if (confirm('초기화 하시겠습니까?')) location.reload();
    }
    function exportExcel() {
        const rows = document.querySelectorAll('#tableBody tr');
        let tsv = '';
        rows.forEach(row => {
            const name = row.querySelector('td:nth-child(2)').innerText;
            const content = row.querySelector('.cell-editor').innerText;
            tsv += `${name}\t${content}\n`;
        });
        navigator.clipboard.writeText(tsv).then(() => alert('복사되었습니다. 엑셀에 붙여넣으세요.'));
    }
</script>