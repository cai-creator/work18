<?php
header('Content-Type: text/plain; charset=utf-8');
echo "请求方法: " . $_SERVER['REQUEST_METHOD'] . "\n";

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo "GET 参数: " . json_encode($_GET) . "\n";
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "POST 参数: " . json_encode($_POST) . "\n";
} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    parse_str(file_get_contents("php://input"), $put_vars);
    echo "PUT 数据: " . json_encode($put_vars) . "\n";
} else {
    echo "其他方法\n";
}
