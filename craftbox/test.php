<?php
// ---------------------------------------------------------
// 1. 설정
// ---------------------------------------------------------
// 기존에 알려주신 API 키입니다. (테스트 후에는 꼭 보안을 위해 재발급 받으세요!)
$apiKey = 'AIzaSyC4u5e0AKBVuRKCORmbL-ZZ_UnAoZKPxVg'; 

// [수정 완료] 사용 가능한 목록에 있는 최신 모델로 변경했습니다.
$model = 'gemini-2.5-flash'; 

// v1beta 엔드포인트 사용
$url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

// ---------------------------------------------------------
// 2. 요청 데이터 (프롬프트)
// ---------------------------------------------------------
$prompt = "안녕! 너는 어떤 모델이니? 자기소개 짧게 해줘.";

$data = [
    "contents" => [
        [
            "parts" => [
                ["text" => $prompt]
            ]
        ]
    ]
];

// ---------------------------------------------------------
// 3. cURL 통신 실행
// ---------------------------------------------------------
$ch = curl_init($url);

curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json'
]);

// 로컬 개발 환경(XAMPP/WAMP 등)에서 SSL 오류가 나면 아래 주석을 해제하세요.
// curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);

curl_close($ch);

// ---------------------------------------------------------
// 4. 결과 출력
// ---------------------------------------------------------
header('Content-Type: text/html; charset=utf-8');

if ($curlError) {
    echo "<h3 style='color:red'>cURL 접속 오류</h3>" . $curlError;
} elseif ($httpCode !== 200) {
    echo "<h3 style='color:red'>API 오류 (HTTP Code: $httpCode)</h3>";
    echo "<b>상세 내용:</b><br><pre>" . htmlspecialchars($response) . "</pre>";
} else {
    // 성공 시 JSON 파싱
    $result = json_decode($response, true);
    
    if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
        $responseText = $result['candidates'][0]['content']['parts'][0]['text'];
        
        echo "<h3>🎉 성공! Gemini 2.5의 답변:</h3>";
        echo "<div style='background:#f0f8ff; padding:20px; border-radius:10px; border:1px solid #ccc;'>";
        echo nl2br(htmlspecialchars($responseText));
        echo "</div>";
    } else {
        echo "<h3>응답 형식 확인 필요</h3>";
        echo "<pre>" . print_r($result, true) . "</pre>";
    }
}
?>