<?php
// pages/payment.php - 멤버십 구독 결제 안내
$rel_path = '../';
require_once '../includes/header.php';

if (!$isLoggedIn) {
    echo "<script>alert('로그인이 필요합니다.'); location.href='../index.php';</script>";
    exit;
}
?>

<div class="container" style="max-width: 600px; margin-top: 50px; text-align: center;">
    <div style="background: white; padding: 40px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
        <h1 style="color: #2c3e50; margin-bottom: 20px;">🟡 우수회원(Premium) 업그레이드</h1>
        <p style="color: #666; margin-bottom: 30px; line-height: 1.6;">
            우수회원이 되어 개인 API 키로 무제한 서비스를 즐기세요.<br>
            선생님의 칼퇴를 위한 최고의 투자입니다.
        </p>

        <div
            style="background: #fff8e1; border: 1px solid #ffe0b2; padding: 20px; border-radius: 8px; margin-bottom: 30px;">
            <h3 style="margin-top: 0; color: #f57f17;">월 3,300원 / 연 33,000원</h3>
            <p style="font-size: 0.9rem; color: #f9a825;">(커피 한 잔 값으로 누리는 자유)</p>
        </div>

        <div style="margin-bottom: 30px; text-align: left; padding: 0 20px;">
            <h4 style="border-bottom: 2px solid #eee; padding-bottom: 10px;">결제 방법 (무통장 입금)</h4>
            <ol style="line-height: 1.8; color: #34495e;">
                <li>아래 계좌로 원하시는 기간만큼 입금해주세요.</li>
                <li><strong>입금자명</strong>은 반드시 <strong>가입하신 사용자명</strong>과 동일하게 해주세요.</li>
                <li>입금 확인 후 관리자가 승인하면 즉시 등급이 변경됩니다.</li>
                <li>승인 완료 시 이메일로 알림을 보내드립니다.</li>
            </ol>

            <div
                style="background: #e3f2fd; padding: 15px; border-radius: 8px; margin-top: 15px; font-weight: bold; text-align: center; color: #0d47a1;">
                농협은행 123-4567-890-12 (예금주: CraftBox)
            </div>
        </div>

        <div style="margin-top: 20px;">
            <button onclick="alert('입금 확인 요청이 전송되었습니다. (실제 기능 아님)');" class="btn btn-warning btn-lg"
                style="width: 100%;">입금했습니다! (승인 요청)</button>
        </div>

        <div style="margin-top: 15px;">
            <a href="membership.php" class="btn btn-outline-secondary">뒤로 가기</a>
        </div>
    </div>
</div>

</body>

</html>