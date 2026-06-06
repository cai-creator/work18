<?php
session_start();
date_default_timezone_set('Asia/Shanghai');
$now = date('Y-m-d H:i:s');

if (!isset($_SESSION['count'])) {
    echo "欢迎首次来访！";
    $_SESSION['count'] = 1;
} else {
    $_SESSION['count']++;
    $last = $_SESSION['last_time'] ?? '未知';
    echo "这是您第 {$_SESSION['count']} 次访问，上次访问时间为 $last";
}
$_SESSION['last_time'] = $now;
