<?php
$ua = $_SERVER['HTTP_USER_AGENT'] ?? '未知';
$lang = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '未提供';
$encoding = $_SERVER['HTTP_ACCEPT_ENCODING'] ?? '未提供';

echo "你的浏览器是：$ua<br>";
echo "语言偏好（Accept-Language）: $lang<br>";
echo "压缩方式（Accept-Encoding）: $encoding<br>";

if (stripos($ua, 'curl') !== false) {
    echo "🤖 机器人侦探，欢迎使用命令行";
}
