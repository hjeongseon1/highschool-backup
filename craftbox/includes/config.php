<?php
// config.php - 통합 설정 파일
// 수정일: 2025-12-18 06:56:25

// 데이터베이스 설정
$db_config = array(
    'host' => 'mysql57db.hosting.kr',
    'dbname' => 'hk0hwupjqi2phhjp_htmlmake',
    'username' => 'hk0hwupjqi2phhjp_hjeongseon',
    'password' => 'h4075923!!',
);

// AI API 설정
$ai_config = array(
    'default_ai' => 'claude',
    'claude_api_key' => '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',
    'gemini_api_key' => 'AIzaSyC4u5e0AKBVuRKCORmbL-ZZ_UnAoZKPxVg',
    'openai_api_key' => '',
);

// 원격 서버 설정 (FTP 대신 HTTP Bridge 사용)
$remote_config = array(
    'url' => '', // 예: http://yiur-server.com/server-bridge.php
    'secret_key' => '', // server-bridge.php의 $my_secret_password와 일치해야 함
);

// 카테고리 구조
$categories = array(
    '학교 업무' =>
        array(
            'subcategories' =>
                array(
                    '일정' =>
                        array(
                            0 =>
                                array(
                                    'name' => '2026 연간 시수 운영 계획',
                                    'url' => 'https://docs.google.com/spreadsheets/d/1gF8Geyquuz6UgXuDnWcWfK69O6IRVxhgsfR3TXvXfng/edit?gid=410666883#gid=410666883',
                                    'desc' => '연간학사일정 및 수업일수 운영 계획',
                                ),
                            1 =>
                                array(
                                    'name' => '학교스케줄러',
                                    'url' => 'https://eduhp.kr/kedu/index.php',
                                    'desc' => '학교 일정 및 개인일정관리프로그',
                                ),
                        ),
                    'AI 도우미' =>
                        array(
                            0 =>
                                array(
                                    'name' => '과목별 세특 도우미',
                                    'url' => 'pages/subject-reports.php',
                                    'desc' => '학생 응답 기반 세특 AI 생성 및 관리',
                                ),
                            1 =>
                                array(
                                    'name' => '행동특성 및 종합의견 도우미',
                                    'url' => 'pages/behavior-reports.php',
                                    'desc' => '학생 자기평가 기반 행발(총평) AI 생성',
                                ),
                            2 =>
                                array(
                                    'name' => '동아리 활동 특기사항 도우미',
                                    'url' => 'pages/club-reports.php',
                                    'desc' => '동아리 활동 기록 기반 세특 AI 생성',
                                ),
                            3 =>
                                array(
                                    'name' => 'NEIS 기재 점검 (규정 위반 체크)',
                                    'url' => 'pages/neis-checker.php',
                                    'desc' => '금지어(토익/대회), 오타, 순화 용어 자동 점검',
                                ),
                        ),
                    '설문관리 시스템' =>
                        array(
                            0 =>
                                array(
                                    'name' => '전자서명 관리시스템',
                                    'url' => 'https://eduhp.kr/signature/admin/login.php',
                                    'desc' => '전자서명이 있는 설문조사할때 사용',
                                ),
                            1 =>
                                array(
                                    'name' => '더 디테일한 전자서명관리',
                                    'url' => 'https://eduhp.kr/pdf-form-system/admin/login.php',
                                    'desc' => '아직 손봐야함.',
                                ),
                        ),
                    'pdf 관련' =>
                        array(
                            0 =>
                                array(
                                    'name' => '온라인 서재',
                                    'url' => 'https://eduhp.kr/pdf/admin.php',
                                    'desc' => 'pdf 문서 업로드, 인쇄물없이 서재 형식으로 출판',
                                ),
                            1 =>
                                array(
                                    'name' => 'pdf  용량 줄이기',
                                    'url' => 'https://eduhp.kr/spdf.php',
                                    'desc' => '내부서버사용. 안전, 광고없',
                                ),
                        ),
                    '교과서' =>
                        array(
                            0 =>
                                array(
                                    'name' => '교과서 선정관리 시스템',
                                    'url' => 'https://eduhp.kr/textbook_selection_system/',
                                    'desc' => '아직은 미완성',
                                ),
                        ),
                    '회의' =>
                        array(
                            0 =>
                                array(
                                    'name' => '회의 출결시스템',
                                    'url' => 'https://eduhp.kr/check/login.php',
                                    'desc' => '아직 수정필요',
                                ),
                        ),
                    '고교학점제' =>
                        array(
                            0 =>
                                array(
                                    'name' => '학점관리 시스템',
                                    'url' => 'https://eduhp.kr/highschool-credit-system/',
                                    'desc' => '손 봐야',
                                ),
                        ),
                    '잡동사니' =>
                        array(
                            0 =>
                                array(
                                    'name' => 'qr 만들기',
                                    'url' => 'https://eduhp.kr/qr.php',
                                    'desc' => '광고없고, 내부서버사용으로 안전',
                                ),
                            1 =>
                                array(
                                    'name' => '수행평가 qr코드 만들기',
                                    'url' => 'https://eduhp.kr/qrmake.php',
                                    'desc' => '나이스 연동',
                                ),
                            2 =>
                                array(
                                    'name' => 'url 단축기',
                                    'url' => 'https://eduhp.kr/s.php',
                                    'desc' => '긴 url 줄이기, 광고없고, 내부서버사용으로 안전',
                                ),
                            3 =>
                                array(
                                    'name' => '지필평가 qr코드 만들기',
                                    'url' => 'https://eduhp.kr/sqr.php',
                                    'desc' => '나이스 연동',
                                ),
                        ),
                ),
        ),
    '개인 제작' =>
        array(
            'subcategories' =>
                array(
                    '여행' =>
                        array(
                        ),
                    '교육청' =>
                        array(
                        ),
                ),
        ),
);
?>