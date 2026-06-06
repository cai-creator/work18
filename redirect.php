<?php
// 如需隐藏 Referer，请取消下一行的注释
// header('Referrer-Policy: no-referrer');
header('Location: target.php', true, 302);
exit;
