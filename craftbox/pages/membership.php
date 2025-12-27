<?php
// pages/membership.php - 멤버십 등급 안내서
$rel_path = '../';
require_once '../includes/header.php';
?>

<div class="container" style="max-width: 1100px; margin-top: 50px;">
    <div class="text-center mb-5" style="margin-bottom: 50px; text-align: center;">
        <h1 style="font-size: 2.5rem; font-weight: 700; color: #2c3e50; margin-bottom: 10px;">멤버십 등급 안내</h1>
        <p style="font-size: 1.1rem; color: #7f8c8d;">선생님의 업무 효율을 높여줄 최적의 플랜을 확인해보세요.</p>
    </div>

    <!-- Pricing Cards / Tier List -->
    <div class="tier-grid">

        <!-- 1. Associate (준회원) -->
        <div class="tier-card associate">
            <div class="tier-header">
                <div class="icon">⚪</div>
                <h3>준회원 (Associate)</h3>
                <span class="badge">방문자</span>
            </div>
            <div class="tier-body">
                <p class="description">가입 직후 또는 이메일 인증 전 단계입니다. 기능을 둘러볼 수 있습니다.</p>
                <ul class="features">
                    <li><span class="check">✓</span> 커뮤니티 읽기 전용</li>
                    <li><span class="check">✓</span> 마이페이지 접속 가능</li>
                    <li class="disabled"><span class="cross">✗</span> AI 도구 체험 불가 (눈팅만 가능)</li>
                </ul>
            </div>
        </div>

        <!-- 2. User (일반회원) - Highlighted as 'Most Popular' equivalent -->
        <div class="tier-card user">
            <div class="tier-header">
                <div class="icon">🔵</div>
                <h3>일반회원 (User)</h3>
                <span class="badge popular">Free User</span>
            </div>
            <div class="tier-body">
                <p class="description">기본 기능은 무료로, AI 기능은 <strong>포인트</strong>로 이용합니다.</p>
                <ul class="features">
                    <li><span class="check">✓</span> <strong>자료 다운로드 & 글쓰기 가능</strong></li>
                    <li><span class="check">✓</span> <strong>AI 도구 이용 가능</strong> (포인트 차감/유료)</li>
                    <li><span class="check">✓</span> <span style="color:#999; font-size:0.85rem;">(개인 API 키 사용
                            불가)</span></li>
                    <li><span class="check">✓</span> 기본 검사 도구 이용</li>
                </ul>
                <a href="charge-points.php" class="btn btn-outline-primary"
                    style="display:block; margin-top:15px; text-align:center;">포인트 충전하기</a>
            </div>
        </div>

        <!-- 3. Premium (우수회원) -->
        <div class="tier-card premium">
            <div class="tier-header">
                <div class="icon">🟡</div>
                <h3>우수회원 (Premium)</h3>
                <span class="badge premium-badge">Best Value</span>
            </div>
            <div class="tier-body">
                <p class="description"><strong>개인 API 키</strong>를 등록하여 <strong>무제한 무료</strong>로 이용하세요.</p>
                <div class="price">월 3,300원 <small>(커피 한 잔)</small></div>
                <ul class="features">
                    <li><span class="check">✓</span> <strong>개인 API 키 등록 가능</strong> (무제한)</li>
                    <li><span class="check">✓</span> AI 생성 속도 우선 처리</li>
                    <li><span class="check">✓</span> 포인트 차감 없음</li>
                    <li><span class="check">✓</span> 모든 프리미엄 기능 해금</li>
                </ul>
                <a href="payment.php" class="btn btn-primary"
                    style="display:block; margin-top:15px; text-align:center;">지금 업그레이드</a>
            </div>
        </div>

    </div>

    <!-- Staff/Admin hidden (Internal Use Only) -->

    <div style="text-align: center; margin-top: 50px; margin-bottom: 50px;">
        <a href="register.php" class="btn btn-primary btn-lg" style="padding: 15px 40px; font-size: 1.2rem;">지금 바로
            시작하기</a>
    </div>
</div>

<style>
    .tier-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 30px;
        align-items: stretch;
    }

    .tier-card {
        background: white;
        border-radius: 16px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        padding: 30px;
        transition: transform 0.3s, box-shadow 0.3s;
        border: 1px solid #f0f0f0;
        position: relative;
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }

    .tier-card:hover {
        transform: translateY(-10px);
        box-shadow: 0 15px 40px rgba(0, 0, 0, 0.1);
    }

    /* User Tier Highlight */
    .tier-card.user {
        border: 2px solid #3498db;
        background: #fdfdfd;
    }

    /* Premium Tier Highlight */
    .tier-card.premium {
        border: 2px solid #f1c40f;
        background: linear-gradient(to bottom, #fff, #fffcf0);
    }

    .tier-header {
        text-align: center;
        margin-bottom: 20px;
    }

    .tier-header .icon {
        font-size: 3rem;
        margin-bottom: 10px;
    }

    .tier-header h3 {
        color: #2c3e50;
        margin: 10px 0;
        font-size: 1.4rem;
    }

    .badge {
        display: inline-block;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 600;
        background: #eee;
        color: #7f8c8d;
    }

    .badge.popular {
        background: #e3f2fd;
        color: #1976d2;
    }

    .badge.premium-badge {
        background: #fff8e1;
        color: #f57f17;
    }

    .tier-body {
        flex: 1;
    }

    .description {
        color: #7f8c8d;
        font-size: 0.95rem;
        margin-bottom: 20px;
        line-height: 1.5;
        min-height: 44px;
    }

    .price {
        font-size: 1.3rem;
        font-weight: 700;
        color: #2c3e50;
        margin-bottom: 20px;
        text-align: center;
    }

    .price small {
        font-size: 0.9rem;
        font-weight: normal;
        color: #999;
    }

    .features {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .features li {
        margin-bottom: 12px;
        font-size: 0.95rem;
        color: #34495e;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .features li.disabled {
        color: #bdc3c7;
        text-decoration: line-through;
    }

    .check {
        color: #27ae60;
        font-weight: bold;
    }

    .cross {
        color: #bdc3c7;
    }

    /* Small Tiers (Staff/Admin) */
    .tier-header-sm {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 1.2rem;
        margin-bottom: 15px;
        color: #2c3e50;
    }

    .tier-body-sm ul {
        list-style: disc;
        padding-left: 20px;
        color: #555;
    }

    .tier-body-sm li {
        margin-bottom: 5px;
        font-size: 0.9rem;
    }

    @media (max-width: 768px) {
        .admin-tiers {
            grid-template-columns: 1fr;
        }
    }
</style>

</body>

</html>