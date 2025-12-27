<?php
// coming-soon.php - 준비 중 페이지
require_once 'header.php';

$featureName = isset($_GET['feature']) ? htmlspecialchars($_GET['feature']) : '서비스';
?>

<main class="main container" style="text-align: center; padding-top: 100px;">
    <div class="glass-panel" style="max-width: 600px; margin: 0 auto; padding: 60px 40px;">
        <div style="font-size: 80px; margin-bottom: 20px;">🚧</div>
        <h1 class="page-title" style="margin-bottom: 20px;">페이지 준비 중입니다</h1>
        <p class="page-description" style="margin-bottom: 40px;">
            요청하신 <strong>'<?php echo $featureName; ?>'</strong> 기능은 현재 개발 진행 중입니다.<br>
            더 나은 서비스를 위해 열심히 준비하고 있으니 조금만 기다려주세요!
        </p>

        <div style="display: flex; gap: 15px; justify-content: center;">
            <a href="index.php" class="btn btn-primary" style="padding: 12px 30px;">메인으로 돌아가기</a>
            <button onclick="history.back()" class="btn btn-outline" style="padding: 12px 30px;">이전 페이지</button>
        </div>
    </div>
</main>

</body>

</html>