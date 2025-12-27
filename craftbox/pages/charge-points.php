<?php
// pages/charge-points.php - 포인트 충전 안내
$rel_path = '../';
require_once '../includes/header.php';

if (!$isLoggedIn) {
    echo "<script>alert('로그인이 필요합니다.'); location.href='../index.php';</script>";
    exit;
}
?>

<div class="container" style="max-width: 600px; margin-top: 50px; text-align: center;">
    <div style="background: white; padding: 40px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
        <h1 style="color: #2c3e50; margin-bottom: 20px;">💰 포인트 충전</h1>
        <p style="color: #666; margin-bottom: 30px; line-height: 1.6;">
            포인트가 부족하신가요?<br>
            포인트를 충전하여 프리미엄 AI 기능을 제한 없이 이용하세요.
        </p>

        <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 30px;">
            <h3 style="margin-top: 0; color: #f39c12;">1,000 P = 1,000원</h3>
            <p style="font-size: 0.9rem; color: #7f8c8d;">(최소 충전 금액: 5,000원)</p>
        </div>

        <div style="margin-bottom: 30px; text-align: left; padding: 0 20px;">
            <h4 style="border-bottom: 2px solid #eee; padding-bottom: 10px;">충전 방법</h4>
            <ol style="line-height: 1.8; color: #34495e;">
                <li>아래 계좌로 충전하실 금액을 입금해주세요.</li>
                <li><strong>입금자명</strong>은 반드시 <strong>가입하신 사용자명</strong>과 동일하게 해주세요.</li>
                <li>입금 확인 후 관리자가 1시간 이내에 포인트를 지급해드립니다.</li>
            </ol>

            <div
                style="background: #e3f2fd; padding: 15px; border-radius: 8px; margin-top: 15px; font-weight: bold; text-align: center; color: #0d47a1;">
                농협은행 123-4567-890-12 (예금주: CraftBox)
            </div>
        </div>

        <div style="margin-top: 20px;">
            <a href="profile.php" class="btn btn-outline">내 정보로 돌아가기</a>
            <a href="../index.php" class="btn btn-primary" style="margin-left: 10px;">메인으로 이동</a>
        </div>
    </div>
</div>

</body>

</html>