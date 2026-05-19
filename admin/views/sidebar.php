<?php
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$navItems = [
    ['href'=>'index.php',    'icon'=>'🏠', 'label'=>'控制台',     'key'=>'index'],
    ['href'=>'prizes.php',   'icon'=>'🎁', 'label'=>'奖品管理',   'key'=>'prizes'],
    ['href'=>'exchange.php',   'icon'=>'📦', 'label'=>'兑换订单',   'key'=>'exchange'],
    ['href'=>'announcements.php','icon'=>'📢','label'=>'公告管理',   'key'=>'announcements'],
    ['href'=>'cdkeys.php',   'icon'=>'💳', 'label'=>'卡密管理',   'key'=>'cdkeys'],
    ['href'=>'users.php',    'icon'=>'👥', 'label'=>'用户管理',   'key'=>'users'],
    ['href'=>'settings.php', 'icon'=>'⚙️', 'label'=>'系统设置',   'key'=>'settings'],
    ['href'=>'../index.php', 'icon'=>'🎮', 'label'=>'查看前台',   'key'=>''],
];
$extLinks = [
    ['href'=>'https://www.czkree.com',         'icon'=>'👤', 'label'=>'作者主页'],
    ['href'=>'https://space.bilibili.com/352977016', 'icon'=>'📺', 'label'=>'B站主页'],
    ['href'=>'https://github.com/huwangkeji',   'icon'=>'🐙', 'label'=>'项目仓库'],
];
?>
<aside class="admin-sidebar">
  <div class="sidebar-logo">🎰 奖拍后台</div>
  <nav class="sidebar-nav">
    <?php foreach ($navItems as $item): ?>
      <a href="<?=htmlspecialchars($item['href'])?>"
         class="<?= $currentPage === $item['key'] ? 'active' : '' ?>">
        <span><?=$item['icon']?></span>
        <span><?=htmlspecialchars($item['label'])?></span>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-divider"></div>
  <nav class="sidebar-nav sidebar-ext">
    <?php foreach ($extLinks as $item): ?>
      <a href="<?=htmlspecialchars($item['href'])?>" target="_blank" rel="noopener">
        <span><?=$item['icon']?></span>
        <span><?=htmlspecialchars($item['label'])?></span>
      </a>
    <?php endforeach; ?>
  </nav>
</aside>
