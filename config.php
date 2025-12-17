<?php
// config.php - 자동 생성된 파일
// 생성일: 2024-xx-xx

$categories = [
    '학교 업무' => [
        'subcategories' => [
            '시간표 관리' => [
                ['name' => '시간표 생성', 'url' => '/schedule/create.php', 'desc' => '학교 시간표 자동 생성'],
                ['name' => '시간표 조회', 'url' => '/schedule/view.php', 'desc' => '생성된 시간표 보기']
            ],
            '성적 관리' => [
                ['name' => '성적 입력', 'url' => '/grade/input.php', 'desc' => '학생 성적 입력'],
                ['name' => '성적 분석', 'url' => '/grade/analysis.php', 'desc' => '성적 통계 분석']
            ]
        ]
    ],
    '개인 취미' => [
        'subcategories' => [
            '골프' => [
                ['name' => '골프장 예약', 'url' => '/golf/booking.php', 'desc' => '태국 골프장 예약 시스템'],
                ['name' => '예약 내역', 'url' => '/golf/history.php', 'desc' => '예약 내역 확인']
            ]
        ]
    ]
];