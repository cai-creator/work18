<?php
$code = isset($_GET['code']) ? intval($_GET['code']) : 200;
$valid = [200, 204, 302, 400, 403, 404, 500, 502, 503];
if (!in_array($code, $valid)) {
    $code = 200;
}

http_response_code($code);
echo "HTTP 状态码: $code";

if ($code === 204) {
    ob_clean();
    header('Content-Length: 0');
    exit;
}
