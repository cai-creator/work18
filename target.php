<?php
$referer = $_SERVER['HTTP_REFERER'] ?? '无 Referer';
echo "你被重定向到了这里！原始请求头中的 Referer 是：$referer";
