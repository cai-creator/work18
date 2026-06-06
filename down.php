<?php
$type = $_GET['type'] ?? 'inline';
$content = "这是绝密情报，请在浏览器内直接阅读。\n第二行数据。";

if ($type === 'attachment') {
    header('Content-Disposition: attachment; filename="confidential.txt"');
    header('Content-Type: text/plain; charset=utf-8');
} else {
    header('Content-Disposition: inline; filename="report.txt"');
    header('Content-Type: text/plain; charset=utf-8');
}
echo $content;
