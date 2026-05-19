<?php
// 默认奖品图（SVG格式）
header('Content-Type: image/svg+xml');
echo '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" width="100" height="100">';
echo '<rect width="100" height="100" rx="12" fill="#2a1a00"/>';
echo '<text x="50" y="68" font-size="56" text-anchor="middle" fill="#FFD700">🎁</text>';
echo '</svg>';
