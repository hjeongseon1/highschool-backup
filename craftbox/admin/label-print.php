<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>라벨 스티커 인쇄 시스템</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Malgun Gothic', sans-serif; padding: 20px; background: #f5f5f5; }
        
        .container { max-width: 1600px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; margin-bottom: 30px; text-align: center; }
        
        .steps { display: flex; margin-bottom: 30px; }
        .step { flex: 1; padding: 15px; text-align: center; background: #f0f0f0; margin: 0 5px; border-radius: 5px; font-weight: bold; }
        .step.active { background: #4CAF50; color: white; }
        
        .content { display: none; }
        .content.active { display: block; }
        
        .section { margin-bottom: 20px; padding: 20px; background: #f9f9f9; border-radius: 5px; }
        .section h2 { color: #555; margin-bottom: 15px; font-size: 18px; border-bottom: 2px solid #4CAF50; padding-bottom: 10px; }
        
        .btn { padding: 12px 25px; margin: 5px; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; font-weight: bold; }
        .btn-primary { background: #4CAF50; color: white; }
        .btn-primary:hover { background: #45a049; }
        .btn-secondary { background: #2196F3; color: white; }
        .btn-secondary:hover { background: #1976D2; }
        .btn-warning { background: #FF9800; color: white; }
        .btn-warning:hover { background: #F57C00; }
        
        .file-upload { padding: 30px; border: 2px dashed #4CAF50; border-radius: 5px; text-align: center; background: white; cursor: pointer; }
        .file-upload:hover { background: #f0f9f0; }
        .file-upload input[type="file"] { display: none; }
        
        table { width: 100%; border-collapse: collapse; background: white; margin-top: 15px; }
        th { padding: 12px; border: 1px solid #ddd; background: #4CAF50; color: white; }
        td { padding: 10px; border: 1px solid #ddd; }
        
        .column-select { margin-top: 20px; }
        .column-checkbox { display: inline-block; margin: 10px 15px; padding: 10px; background: white; border: 2px solid #ddd; border-radius: 5px; cursor: pointer; }
        .column-checkbox:hover { border-color: #4CAF50; }
        .column-checkbox input[type="checkbox"] { margin-right: 8px; }
        .column-checkbox.selected { background: #e8f5e9; border-color: #4CAF50; }
        
        .preset-buttons { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .preset-btn { padding: 10px 20px; background: #2196F3; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; }
        .preset-btn:hover { background: #1976D2; }
        
        .label-editor { display: flex; gap: 30px; margin-top: 20px; }
        .editor-preview { flex: 1; }
        .editor-controls { flex: 1; }
        
        .label-canvas { 
            border: 2px solid #ddd; 
            background: white; 
            position: relative; 
            margin: 0 auto;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .label-field { 
            position: absolute; 
            padding: 5px; 
            cursor: move; 
            border: 1px dashed transparent;
            user-select: none;
        }
        .label-field:hover { 
            border-color: #2196F3; 
            background: rgba(33, 150, 243, 0.1);
        }
        .label-field.selected { 
            border-color: #4CAF50; 
            background: rgba(76, 175, 80, 0.1);
            border-style: solid;
        }
        
        .field-controls { background: white; padding: 15px; border-radius: 5px; margin-bottom: 15px; border: 1px solid #ddd; }
        .field-controls h3 { margin-bottom: 10px; color: #333; font-size: 16px; }
        
        .form-group { margin-bottom: 12px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; color: #666; font-size: 13px; }
        .form-group input, .form-group select { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        
        .preview-area { margin-top: 30px; }
        
        @media print {
            @page {
                size: A4;
                margin: 0;
            }
            
            body { background: white; padding: 0; margin: 0; }
            .container { box-shadow: none; padding: 0; max-width: 100%; margin: 0; }
            .steps { display: none !important; }
            #content1, #content2 { display: none !important; }
            #content3 { display: block !important; }
            .btn, h1 { display: none !important; }
            .preview-area { display: block !important; margin: 0; padding: 0; }
            .label { border: none !important; }
            .label-page { page-break-after: always; margin: 0; }
        }
        
        .label-page { 
            width: 210mm; 
            min-height: 297mm; 
            margin: 0 auto;
            background: white;
            position: relative;
            page-break-after: always;
        }
        
        .label-container { 
            display: flex;
            flex-wrap: wrap;
            width: 100%;
            height: 100%;
        }
        
        .label { 
            border: 1px dashed #ccc;
            position: relative;
            overflow: hidden;
        }
        
        .row { display: flex; gap: 15px; }
        .col { flex: 1; }
    </style>
</head>
<body>
    <div class="container">
        <h1>📋 라벨 스티커 인쇄 시스템</h1>
        
        <!-- 단계 표시 -->
        <div class="steps">
            <div class="step active" id="step1">1. 데이터 입력</div>
            <div class="step" id="step2">2. 레이아웃 편집</div>
            <div class="step" id="step3">3. 미리보기 & 인쇄</div>
        </div>
        
        <!-- 1단계: 데이터 입력 -->
        <div id="content1" class="content active">
            <div class="section">
                <h2>📂 엑셀 파일 업로드</h2>
                <div class="file-upload" onclick="document.getElementById('excelFile').click()">
                    <input type="file" id="excelFile" accept=".xlsx,.xls,.csv" onchange="handleFileUpload(event)">
                    <p style="font-size: 18px; margin-bottom: 10px;">📁 클릭하여 엑셀 파일 선택</p>
                    <p style="color: #666;">또는 파일을 여기에 드래그하세요</p>
                </div>
                <button class="btn btn-secondary" onclick="downloadTemplate()" style="margin-top: 15px;">📥 엑셀 양식 다운로드</button>
            </div>
            
            <div class="section" id="dataSection" style="display: none;">
                <h2>📊 데이터 확인</h2>
                <div id="dataPreview"></div>
                
                <div class="column-select">
                    <h3 style="margin-bottom: 15px; color: #333;">✅ 라벨에 출력할 열 선택</h3>
                    <div id="columnCheckboxes"></div>
                </div>
                
                <div style="text-align: center; margin-top: 30px;">
                    <button class="btn btn-primary" onclick="goToStep2()">다음 단계 →</button>
                </div>
            </div>
        </div>
        
        <!-- 2단계: 레이아웃 편집 -->
        <div id="content2" class="content">
            <div class="section">
                <h2>📐 라벨 규격 선택</h2>
                <div class="preset-buttons">
                    <button class="preset-btn" onclick="setPreset('3104')">폼텍 3104 (10칸)</button>
                    <button class="preset-btn" onclick="setPreset('3640')">폼텍 3640 (24칸)</button>
                    <button class="preset-btn" onclick="setPreset('3130')">폼텍 3130 (18칸)</button>
                    <button class="preset-btn" onclick="setPreset('3170')">폼텍 3170 (14칸)</button>
                    <button class="preset-btn" onclick="setPreset('3180')">폼텍 3180 (20칸)</button>
                </div>
            </div>
            
            <div class="section">
                <h2>🎨 레이아웃 편집</h2>
                <p style="color: #666; margin-bottom: 15px;">첫 번째 라벨을 편집하면 모든 라벨에 동일하게 적용됩니다. 텍스트를 드래그하여 위치를 조정하세요.</p>
                <button class="btn btn-secondary" onclick="addFreeText()" style="margin-bottom: 15px;">+ 자유 텍스트 추가</button>
                
                <div class="label-editor">
                    <div class="editor-preview">
                        <h3 style="margin-bottom: 10px;">첫 번째 라벨 미리보기</h3>
                        <div id="labelCanvas" class="label-canvas"></div>
                    </div>
                    
                    <div class="editor-controls">
                        <div class="field-controls">
                            <h3>선택한 필드 편집</h3>
                            <div id="fieldEditor">
                                <p style="color: #999;">← 왼쪽에서 텍스트를 클릭하여 선택하세요</p>
                            </div>
                        </div>
                        
                        <div class="field-controls">
                            <h3>🎯 미세 조정</h3>
                            <div class="row">
                                <div class="col">
                                    <div class="form-group">
                                        <label>좌우 이동 (mm)</label>
                                        <input type="number" id="offset_x" value="0" step="0.1">
                                    </div>
                                </div>
                                <div class="col">
                                    <div class="form-group">
                                        <label>상하 이동 (mm)</label>
                                        <input type="number" id="offset_y" value="0" step="0.1">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div style="text-align: center; margin-top: 30px;">
                    <button class="btn btn-secondary" onclick="goToStep1()">← 이전</button>
                    <button class="btn btn-primary" onclick="goToStep3()">다음 단계 →</button>
                </div>
            </div>
        </div>
        
        <!-- 3단계: 미리보기 & 인쇄 -->
        <div id="content3" class="content">
            <div style="text-align: center; margin-bottom: 20px;">
                <button class="btn btn-secondary" onclick="goToStep2()">← 이전</button>
                <button class="btn btn-primary" onclick="generateFinalPreview()">🔄 미리보기 생성</button>
                <button class="btn btn-warning" onclick="window.print()">🖨️ 인쇄하기</button>
            </div>
            
            <div class="preview-area" id="previewArea"></div>
        </div>
    </div>
    
    <script>
        let excelData = [];
        let selectedColumns = [];
        let labelLayout = {
            cols: 2,
            rows: 5,
            width: 99.1,
            height: 57.3,
            marginTop: 8.5,
            marginLeft: 5.75,
            gapH: 2.5,
            gapV: 0
        };
        let fieldSettings = [];
        let selectedField = null;
        let freeTexts = []; // 자유 텍스트 저장
        let nextFreeTextId = 0;
        
        // 엑셀 양식 다운로드
        function downloadTemplate() {
            const wb = XLSX.utils.book_new();
            const ws_data = [
                ['교회명', '담임목사', '전화번호', '주소'],
                ['', '', '', ''],
                ['', '', '', '']
            ];
            const ws = XLSX.utils.aoa_to_sheet(ws_data);
            XLSX.utils.book_append_sheet(wb, ws, '라벨데이터');
            XLSX.writeFile(wb, '라벨_데이터_양식.xlsx');
        }
        
        // 엑셀 파일 업로드
        function handleFileUpload(e) {
            const file = e.target.files[0];
            if (!file) return;
            
            const reader = new FileReader();
            reader.onload = function(e) {
                const data = new Uint8Array(e.target.result);
                const workbook = XLSX.read(data, {type: 'array'});
                const firstSheet = workbook.Sheets[workbook.SheetNames[0]];
                const jsonData = XLSX.utils.sheet_to_json(firstSheet, {header: 1});
                
                if (jsonData.length === 0) {
                    alert('파일에 데이터가 없습니다.');
                    return;
                }
                
                excelData = jsonData;
                displayDataPreview();
                document.getElementById('dataSection').style.display = 'block';
            };
            reader.readAsArrayBuffer(file);
        }
        
        // 데이터 미리보기 표시
        function displayDataPreview() {
            const headers = excelData[0];
            const rows = excelData.slice(1, 6); // 최대 5행만 미리보기
            
            let html = '<table><thead><tr>';
            headers.forEach(header => {
                html += '<th>' + header + '</th>';
            });
            html += '</tr></thead><tbody>';
            
            rows.forEach(row => {
                html += '<tr>';
                headers.forEach((_, index) => {
                    html += '<td>' + (row[index] || '') + '</td>';
                });
                html += '</tr>';
            });
            
            html += '</tbody></table>';
            html += '<p style="margin-top: 10px; color: #666;">총 ' + (excelData.length - 1) + '개 행</p>';
            
            document.getElementById('dataPreview').innerHTML = html;
            
            // 열 선택 체크박스 생성
            let checkboxHtml = '';
            headers.forEach((header, index) => {
                checkboxHtml += `
                    <label class="column-checkbox" onclick="toggleColumn(${index}, this)">
                        <input type="checkbox" value="${index}">
                        <span>${header}</span>
                    </label>
                `;
            });
            document.getElementById('columnCheckboxes').innerHTML = checkboxHtml;
        }
        
        // 열 선택 토글
        function toggleColumn(index, element) {
            const checkbox = element.querySelector('input[type="checkbox"]');
            checkbox.checked = !checkbox.checked;
            
            if (checkbox.checked) {
                element.classList.add('selected');
                if (!selectedColumns.includes(index)) {
                    selectedColumns.push(index);
                }
            } else {
                element.classList.remove('selected');
                selectedColumns = selectedColumns.filter(i => i !== index);
            }
        }
        
        // 2단계로 이동
        function goToStep2() {
            if (selectedColumns.length === 0) {
                alert('최소 1개 이상의 열을 선택해주세요.');
                return;
            }
            
            switchStep(2);
            initializeLabelEditor();
        }
        
        // 레이블 에디터 초기화
        function initializeLabelEditor() {
            const canvas = document.getElementById('labelCanvas');
            canvas.style.width = labelLayout.width + 'mm';
            canvas.style.height = labelLayout.height + 'mm';
            canvas.innerHTML = '';
            
            fieldSettings = [];
            const headers = excelData[0];
            const firstDataRow = excelData[1] || [];
            
            // 선택된 열의 필드 생성
            selectedColumns.forEach((colIndex, arrayIndex) => {
                const field = {
                    column: colIndex,
                    label: headers[colIndex],
                    value: firstDataRow[colIndex] || headers[colIndex],
                    x: 5,
                    y: 5 + (arrayIndex * 15),
                    fontSize: 12,
                    fontWeight: 'normal',
                    textAlign: 'left'
                };
                fieldSettings.push(field);
                
                const fieldElement = createFieldElement(field, arrayIndex);
                canvas.appendChild(fieldElement);
            });
        }
        
        // 필드 엘리먼트 생성
        function createFieldElement(field, index) {
            const div = document.createElement('div');
            div.className = 'label-field';
            div.dataset.index = index;
            div.style.left = field.x + 'mm';
            div.style.top = field.y + 'mm';
            div.style.fontSize = field.fontSize + 'pt';
            div.style.fontWeight = field.fontWeight;
            div.style.textAlign = field.textAlign;
            
            // 접두사/접미사 적용
            const prefix = field.prefix || '';
            const suffix = field.suffix || '';
            div.textContent = prefix + (prefix ? ' ' : '') + field.value + (suffix ? ' ' : '') + suffix;
            
            // 클릭 이벤트
            div.onclick = function(e) {
                e.stopPropagation();
                selectField(index);
            };
            
            // 드래그 이벤트
            makeDraggable(div, field);
            
            return div;
        }
        
        // 필드 선택
        function selectField(index) {
            selectedField = index;
            
            // 모든 필드에서 selected 클래스 제거
            document.querySelectorAll('.label-field').forEach(el => {
                el.classList.remove('selected');
            });
            
            // 선택된 필드에 selected 클래스 추가
            document.querySelector(`.label-field[data-index="${index}"]`).classList.add('selected');
            
            // 편집 컨트롤 업데이트
            updateFieldEditor();
        }
        
        // 필드 에디터 업데이트
        function updateFieldEditor() {
            if (selectedField === null) return;
            
            const field = fieldSettings[selectedField];
            const html = `
                <div class="form-group">
                    <label>열 이름</label>
                    <input type="text" value="${field.label}" disabled>
                </div>
                <div class="form-group">
                    <label>접두사 (앞에 붙는 텍스트)</label>
                    <input type="text" value="${field.prefix || ''}" placeholder="예: 담임목사" onchange="updateFieldProperty('prefix', this.value)">
                </div>
                <div class="form-group">
                    <label>접미사 (뒤에 붙는 텍스트)</label>
                    <input type="text" value="${field.suffix || ''}" placeholder="예: 목사님" onchange="updateFieldProperty('suffix', this.value)">
                </div>
                <div class="form-group">
                    <label>글꼴 크기 (pt)</label>
                    <input type="number" value="${field.fontSize}" min="8" max="48" onchange="updateFieldProperty('fontSize', this.value)">
                </div>
                <div class="form-group">
                    <label>글꼴 굵기</label>
                    <select onchange="updateFieldProperty('fontWeight', this.value)">
                        <option value="normal" ${field.fontWeight === 'normal' ? 'selected' : ''}>보통</option>
                        <option value="bold" ${field.fontWeight === 'bold' ? 'selected' : ''}>굵게</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>정렬</label>
                    <select onchange="updateFieldProperty('textAlign', this.value)">
                        <option value="left" ${field.textAlign === 'left' ? 'selected' : ''}>왼쪽</option>
                        <option value="center" ${field.textAlign === 'center' ? 'selected' : ''}>가운데</option>
                        <option value="right" ${field.textAlign === 'right' ? 'selected' : ''}>오른쪽</option>
                    </select>
                </div>
            `;
            
            document.getElementById('fieldEditor').innerHTML = html;
        }
        
        // 필드 속성 업데이트
        function updateFieldProperty(property, value) {
            if (selectedField === null) return;
            
            fieldSettings[selectedField][property] = property === 'fontSize' ? parseInt(value) : value;
            
            const element = document.querySelector(`.label-field[data-index="${selectedField}"]`);
            if (property === 'fontSize') {
                element.style.fontSize = value + 'pt';
            } else if (property === 'fontWeight') {
                element.style.fontWeight = value;
            } else if (property === 'textAlign') {
                element.style.textAlign = value;
            } else if (property === 'prefix' || property === 'suffix') {
                // 접두사/접미사 변경 시 텍스트 갱신
                const field = fieldSettings[selectedField];
                const prefix = field.prefix || '';
                const suffix = field.suffix || '';
                element.textContent = prefix + (prefix ? ' ' : '') + field.value + (suffix ? ' ' : '') + suffix;
            }
        }
        
        // 자유 텍스트 추가
        function addFreeText() {
            const text = prompt('추가할 텍스트를 입력하세요:', '귀하');
            if (!text) return;
            
            const freeText = {
                id: nextFreeTextId++,
                text: text,
                x: 10,
                y: 30,
                fontSize: 12,
                fontWeight: 'normal',
                textAlign: 'left',
                isFreeText: true
            };
            
            freeTexts.push(freeText);
            
            const canvas = document.getElementById('labelCanvas');
            const element = createFreeTextElement(freeText);
            canvas.appendChild(element);
        }
        
        // 자유 텍스트 엘리먼트 생성
        function createFreeTextElement(freeText) {
            const div = document.createElement('div');
            div.className = 'label-field';
            div.dataset.freetextid = freeText.id;
            div.style.left = freeText.x + 'mm';
            div.style.top = freeText.y + 'mm';
            div.style.fontSize = freeText.fontSize + 'pt';
            div.style.fontWeight = freeText.fontWeight;
            div.style.textAlign = freeText.textAlign;
            div.style.color = '#2196F3'; // 자유 텍스트는 파란색으로 표시
            div.textContent = freeText.text;
            
            // 클릭 이벤트
            div.onclick = function(e) {
                e.stopPropagation();
                selectFreeText(freeText.id);
            };
            
            // 드래그 이벤트
            makeDraggable(div, freeText);
            
            return div;
        }
        
        // 자유 텍스트 선택
        function selectFreeText(id) {
            selectedField = null;
            
            // 모든 필드에서 selected 클래스 제거
            document.querySelectorAll('.label-field').forEach(el => {
                el.classList.remove('selected');
            });
            
            // 선택된 자유 텍스트에 selected 클래스 추가
            document.querySelector(`.label-field[data-freetextid="${id}"]`).classList.add('selected');
            
            // 편집 컨트롤 업데이트
            updateFreeTextEditor(id);
        }
        
        // 자유 텍스트 에디터 업데이트
        function updateFreeTextEditor(id) {
            const freeText = freeTexts.find(ft => ft.id === id);
            if (!freeText) return;
            
            const html = `
                <div class="form-group">
                    <label>텍스트 내용</label>
                    <input type="text" value="${freeText.text}" onchange="updateFreeTextProperty(${id}, 'text', this.value)">
                </div>
                <div class="form-group">
                    <label>글꼴 크기 (pt)</label>
                    <input type="number" value="${freeText.fontSize}" min="8" max="48" onchange="updateFreeTextProperty(${id}, 'fontSize', this.value)">
                </div>
                <div class="form-group">
                    <label>글꼴 굵기</label>
                    <select onchange="updateFreeTextProperty(${id}, 'fontWeight', this.value)">
                        <option value="normal" ${freeText.fontWeight === 'normal' ? 'selected' : ''}>보통</option>
                        <option value="bold" ${freeText.fontWeight === 'bold' ? 'selected' : ''}>굵게</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>정렬</label>
                    <select onchange="updateFreeTextProperty(${id}, 'textAlign', this.value)">
                        <option value="left" ${freeText.textAlign === 'left' ? 'selected' : ''}>왼쪽</option>
                        <option value="center" ${freeText.textAlign === 'center' ? 'selected' : ''}>가운데</option>
                        <option value="right" ${freeText.textAlign === 'right' ? 'selected' : ''}>오른쪽</option>
                    </select>
                </div>
                <button class="btn btn-danger" onclick="deleteFreeText(${id})" style="width: 100%; margin-top: 10px;">삭제</button>
            `;
            
            document.getElementById('fieldEditor').innerHTML = html;
        }
        
        // 자유 텍스트 속성 업데이트
        function updateFreeTextProperty(id, property, value) {
            const freeText = freeTexts.find(ft => ft.id === id);
            if (!freeText) return;
            
            freeText[property] = property === 'fontSize' ? parseInt(value) : value;
            
            const element = document.querySelector(`.label-field[data-freetextid="${id}"]`);
            if (property === 'text') {
                element.textContent = value;
            } else if (property === 'fontSize') {
                element.style.fontSize = value + 'pt';
            } else if (property === 'fontWeight') {
                element.style.fontWeight = value;
            } else if (property === 'textAlign') {
                element.style.textAlign = value;
            }
        }
        
        // 자유 텍스트 삭제
        function deleteFreeText(id) {
            if (!confirm('이 텍스트를 삭제하시겠습니까?')) return;
            
            freeTexts = freeTexts.filter(ft => ft.id !== id);
            document.querySelector(`.label-field[data-freetextid="${id}"]`).remove();
            document.getElementById('fieldEditor').innerHTML = '<p style="color: #999;">← 왼쪽에서 텍스트를 클릭하여 선택하세요</p>';
        }
        
        // 드래그 가능하게 만드는 공통 함수
        function makeDraggable(element, dataObject) {
            let isDragging = false;
            let startX, startY, initialLeft, initialTop;
            
            element.onmousedown = function(e) {
                isDragging = true;
                startX = e.clientX;
                startY = e.clientY;
                initialLeft = parseFloat(element.style.left);
                initialTop = parseFloat(element.style.top);
                e.preventDefault();
            };
            
            document.addEventListener('mousemove', function(e) {
                if (!isDragging) return;
                
                const deltaX = (e.clientX - startX) * 0.26;
                const deltaY = (e.clientY - startY) * 0.26;
                
                const newLeft = initialLeft + deltaX;
                const newTop = initialTop + deltaY;
                
                element.style.left = newLeft + 'mm';
                element.style.top = newTop + 'mm';
                
                dataObject.x = newLeft;
                dataObject.y = newTop;
            });
            
            document.addEventListener('mouseup', function() {
                isDragging = false;
            });
        }
        
        // 프리셋 설정
        function setPreset(type) {
            const presets = {
                '3104': { cols: 2, rows: 5, width: 99.1, height: 57.3, marginTop: 8.5, marginLeft: 5.75, gapH: 2.5, gapV: 0 },
                '3640': { cols: 3, rows: 8, width: 70, height: 33.8, marginTop: 8.5, marginLeft: 0, gapH: 0, gapV: 0 },
                '3130': { cols: 3, rows: 6, width: 70, height: 46.6, marginTop: 8.5, marginLeft: 0, gapH: 0, gapV: 0 },
                '3170': { cols: 2, rows: 7, width: 99.1, height: 38.5, marginTop: 8.5, marginLeft: 5.75, gapH: 2.5, gapV: 0.5 },
                '3180': { cols: 2, rows: 10, width: 99.1, height: 28.5, marginTop: 8.5, marginLeft: 5.75, gapH: 2.5, gapV: 0 }
            };
            
            labelLayout = presets[type];
            initializeLabelEditor();
        }
        
        // 3단계로 이동
        function goToStep3() {
            switchStep(3);
        }
        
        // 최종 미리보기 생성
        function generateFinalPreview() {
            const offsetX = parseFloat(document.getElementById('offset_x').value) || 0;
            const offsetY = parseFloat(document.getElementById('offset_y').value) || 0;
            
            const marginLeft = labelLayout.marginLeft + offsetX;
            const marginTop = labelLayout.marginTop + offsetY;
            
            const dataRows = excelData.slice(1); // 헤더 제외
            const labelsPerPage = labelLayout.cols * labelLayout.rows;
            const totalPages = Math.ceil(dataRows.length / labelsPerPage);
            
            let html = '';
            
            for (let page = 0; page < totalPages; page++) {
                html += '<div class="label-page">';
                html += '<div class="label-container" style="padding-top: ' + marginTop + 'mm; padding-left: ' + marginLeft + 'mm;">';
                
                const startIdx = page * labelsPerPage;
                const endIdx = Math.min(startIdx + labelsPerPage, dataRows.length);
                
                for (let i = startIdx; i < startIdx + labelsPerPage; i++) {
                    const row = i < dataRows.length ? dataRows[i] : null;
                    
                    const width = labelLayout.width + (labelLayout.gapH / 2);
                    const height = labelLayout.height + (labelLayout.gapV / 2);
                    
                    html += '<div class="label" style="width: ' + width + 'mm; height: ' + height + 'mm;">';
                    
                    if (row) {
                        // 각 필드 렌더링 (접두사/접미사 포함)
                        fieldSettings.forEach(field => {
                            const value = row[field.column] || '';
                            const prefix = field.prefix || '';
                            const suffix = field.suffix || '';
                            const displayValue = prefix + (prefix ? ' ' : '') + value + (suffix ? ' ' : '') + suffix;
                            
                            html += '<div style="position: absolute; left: ' + field.x + 'mm; top: ' + field.y + 'mm; font-size: ' + field.fontSize + 'pt; font-weight: ' + field.fontWeight + '; text-align: ' + field.textAlign + ';">';
                            html += displayValue;
                            html += '</div>';
                        });
                        
                        // 자유 텍스트 렌더링
                        freeTexts.forEach(freeText => {
                            html += '<div style="position: absolute; left: ' + freeText.x + 'mm; top: ' + freeText.y + 'mm; font-size: ' + freeText.fontSize + 'pt; font-weight: ' + freeText.fontWeight + '; text-align: ' + freeText.textAlign + ';">';
                            html += freeText.text;
                            html += '</div>';
                        });
                    }
                    
                    html += '</div>';
                }
                
                html += '</div></div>';
            }
            
            document.getElementById('previewArea').innerHTML = html;
        }
        
        // 단계 전환
        function switchStep(step) {
            document.querySelectorAll('.step').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.content').forEach(el => el.classList.remove('active'));
            
            document.getElementById('step' + step).classList.add('active');
            document.getElementById('content' + step).classList.add('active');
        }
        
        function goToStep1() { switchStep(1); }
        function goToStep2() { switchStep(2); }
        
        // 드래그 앤 드롭
        const fileUpload = document.querySelector('.file-upload');
        
        fileUpload.addEventListener('dragover', (e) => {
            e.preventDefault();
            fileUpload.style.background = '#e8f5e9';
        });
        
        fileUpload.addEventListener('dragleave', () => {
            fileUpload.style.background = 'white';
        });
        
        fileUpload.addEventListener('drop', (e) => {
            e.preventDefault();
            fileUpload.style.background = 'white';
            
            const file = e.dataTransfer.files[0];
            if (file) {
                document.getElementById('excelFile').files = e.dataTransfer.files;
                handleFileUpload({ target: { files: [file] } });
            }
        });
        
        // 캔버스 클릭 시 선택 해제
        document.getElementById('labelCanvas')?.addEventListener('click', function(e) {
            if (e.target === this) {
                document.querySelectorAll('.label-field').forEach(el => {
                    el.classList.remove('selected');
                });
                selectedField = null;
                document.getElementById('fieldEditor').innerHTML = '<p style="color: #999;">← 왼쪽에서 텍스트를 클릭하여 선택하세요</p>';
            }
        });
    </script>
</body>
</html>