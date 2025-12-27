<?php
// includes/functions.php

/**
 * 포인트 변경 및 로그 기록 함수 (Transaction Safe)
 * @param int $userId 대상 회원 ID
 * @param int $amount 변경할 금액 (양수=지급, 음수=차감)
 * @param string $type 변경 사유 코드 (e.g. 'ai_use', 'signup_bonus')
 * @param string $desc 상세 설명
 * @return bool 성공 여부
 */
function changePoints($userId, $amount, $type, $desc = '')
{
    // global $pdo; // 외부 PDO 사용 시
    // 안전을 위해 이 함수 내에서 $pdo가 없다면 config를 통해 연결하거나 global을 씁니다.
    // 여기서는 가장 일반적인 global $pdo 방식을 쓰되, 호출하는 쪽에서 이미 db 연결이 되어있다고 가정합니다.
    global $pdo;

    if (!$pdo) {
        // 혹시 연결이 안되어있을 경우 대비 (config.php가 include 안된 상태면 에러남)
        return false;
    }

    try {
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
        }

        // 1. 현재 포인트 조회 (Lock)
        $stmt = $pdo->prepare("SELECT points FROM users WHERE user_id = ? FOR UPDATE");
        $stmt->execute([$userId]);
        $current = $stmt->fetchColumn();

        if ($current === false) {
            // 유저 없음
            $pdo->rollBack();
            return false;
        }

        // 2. 차감 시 잔액 확인
        if ($amount < 0 && ($current + $amount) < 0) {
            $pdo->rollBack();
            return false; // 잔액 부족
        }

        // 3. Update
        $newBalance = $current + $amount;
        $stmt = $pdo->prepare("UPDATE users SET points = ? WHERE user_id = ?");
        $stmt->execute([$newBalance, $userId]);

        // 4. Log
        $stmt = $pdo->prepare("INSERT INTO point_logs (user_id, amount, current_balance, type, description) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$userId, $amount, $newBalance, $type, $desc]);

        $pdo->commit();
        return true;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return false;
    }
}
?>