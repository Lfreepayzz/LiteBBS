<?php
declare(strict_types=1);

?>
<!doctype html>
<html lang="<?= e($c['locale'] ?? 'zh-CN') ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="icon" href="/assets/index.svg?v=<?= e(asset_version(__DIR__.'/../../assets/index.svg')) ?>" type="image/svg+xml">
  <?= seo_head($isHomePage ? (string)($c['site'] ?? 'LiteBBS') : $title, $description, $indexable, $canonical, $c) ?>
  <?= $theme_assets ?>
  <?= $plugin_stylesheets ?>
  <?= $theme_slots['head'] ?? '' ?>
</head>
<body class="<?= $isTopicPage ? 'topic-page ' : '' ?><?= $isTopicPage || in_array($requestPath, ['/login', '/register', '/new', '/me', '/messages', '/search'], true) || str_starts_with($requestPath, '/market') || str_starts_with($requestPath, '/u/') ? 'aurora-focus-page' : '' ?>" data-aurora-signed-in="<?= $user ? 'true' : 'false' ?>">
  <a class="aurora-skip-link" href="#main-content">跳到主要内容</a>
  <header class="aurora-header">
    <div class="aurora-header-inner">
      <a href="/" class="aurora-brand" aria-label="<?= e($c['site'] ?? 'LiteBBS') ?> 首页"><span class="aurora-brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M12 2.6 20.2 7.2v9.6L12 21.4 3.8 16.8V7.2L12 2.6Z" stroke="currentColor" stroke-width="1.6"/><circle cx="12" cy="12" r="3" fill="currentColor"/></svg></span><span><?= e($c['site'] ?? 'LiteBBS') ?></span></a>
      <nav class="aurora-nav" aria-label="主导航"><a href="/"<?= $isHomePage ? ' aria-current="page"' : '' ?>>首页</a><a href="/search"<?= $requestPath === '/search' ? ' aria-current="page"' : '' ?>>发现</a><a href="/market"<?= str_starts_with($requestPath, '/market') ? ' aria-current="page"' : '' ?>>开发者</a><?= $theme_slots['navigation'] ?? '' ?></nav>
      <form class="aurora-header-search" action="/search" method="get" role="search"><label class="aurora-visually-hidden" for="aurora-search">搜索讨论</label><input id="aurora-search" name="q" type="search" maxlength="60" placeholder="搜索讨论"><button type="submit" aria-label="搜索"><svg class="aurora-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="6.4" stroke="currentColor" stroke-width="1.8"/><path d="m16 16 4.2 4.2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></button></form>
      <div class="aurora-account <?= $user ? 'aurora-account-member' : 'aurora-account-guest' ?>">
        <?php if ($user): ?>
          <?php [$unreadNotifications, $unreadMessages] = unread_counts((int)$user['id']); ?>
          <a class="aurora-alert-link aurora-notification-link<?= ($unreadNotifications || $unreadMessages) ? ' aurora-has-unread-alerts' : '' ?>" href="/me?tab=notifications"><svg class="aurora-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6.4 9.6a5.6 5.6 0 0 1 11.2 0c0 4 1.4 5.2 1.4 5.2H5s1.4-1.2 1.4-5.2Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M10 18a2.2 2.2 0 0 0 4 0" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg><span class="aurora-link-label">通知</span><?php if ($unreadNotifications): ?><span class="aurora-alert-count" aria-label="<?= $unreadNotifications ?> 条未读通知"><?= $unreadNotifications > 99 ? '99+' : $unreadNotifications ?></span><?php endif; ?></a>
          <a class="aurora-alert-link" href="/messages"<?= $requestPath === '/messages' ? ' aria-current="page"' : '' ?>><svg class="aurora-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 6.5h16v11H4v-11Z" stroke="currentColor" stroke-width="1.7"/><path d="m4.6 7.2 7.4 6 7.4-6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg><span class="aurora-link-label">私信</span><?php if ($unreadMessages): ?><span class="aurora-alert-count" aria-label="<?= $unreadMessages ?> 条未读私信"><?= $unreadMessages > 99 ? '99+' : $unreadMessages ?></span><?php endif; ?></a>
          <?php if (($user['role'] ?? '') === 'admin'): ?><a class="aurora-admin" href="/admin">管理</a><?php endif; ?>
          <a href="/me" class="aurora-user"><span><?php if (!empty($user['avatar_path'])): ?><img src="/avatar/<?= (int)$user['id'] ?>?v=<?= rawurlencode((string)$user['avatar_path']) ?>" alt=""><?php else: ?><?= e(text_slice($user['username'], 0, 1)) ?><?php endif; ?></span><b>我的</b><em><?= e($user['username']) ?></em></a>
          <form method="post" action="/logout"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><button type="submit" aria-label="退出登录"><svg class="aurora-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M14 5.5H7.5v13H14" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/><path d="M12.5 12h8m0 0-3-3m3 3-3 3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg><span class="aurora-logout-label">退出</span></button></form>
        <?php else: ?><a href="/login">登录</a><a class="aurora-join" href="/register">注册</a><?php endif; ?>
      </div>
    </div>
  </header>
  <main class="aurora-main" id="main-content" tabindex="-1">
     <div class="aurora-breadcrumb"><a href="/">社区</a><span>/</span><strong><?= e($title) ?></strong><?= $theme_slots['header_after'] ?? '' ?></div>
    <div class="aurora-grid"><section class="aurora-content"><?= extension_slot('page.content.before', ['path'=>$requestPath, 'title'=>$title, 'user'=>$user, 'is_admin'=>false]) ?><?php if ($requestPath === '/messages' && $user): ?><section class="member-center aurora-messages-center"><header class="member-hero"><span class="member-avatar"><?php if (!empty($user['avatar_path'])): ?><img src="/avatar/<?= (int)$user['id'] ?>?v=<?= rawurlencode((string)$user['avatar_path']) ?>" alt=""><?php else: ?><?= e(text_slice($user['username'], 0, 1)) ?><?php endif; ?></span><div><p class="eyebrow">ACCOUNT CENTER</p><h1><?= e($user['username']) ?></h1><p>账户私信与会话管理</p></div><a href="/u/<?= rawurlencode($user['username']) ?>">公开资料</a></header><nav class="member-tabs" aria-label="会员中心"><a href="/me?tab=overview">概览</a><a href="/me?tab=profile">个人资料</a><a href="/me?tab=security">账户安全</a><a href="/me?tab=notifications">通知</a><a href="/messages" aria-current="page">私信</a><a href="/me?tab=bookmarks">收藏</a><a href="/me?tab=blocks">屏蔽用户</a></nav><div class="member-panel"><?php endif; ?><?= $body ?><?php if ($requestPath === '/messages' && $user): ?></div></section><?php endif; ?><?= extension_slot('page.content.after', ['path'=>$requestPath, 'title'=>$title, 'user'=>$user, 'is_admin'=>false]) ?></section><div class="aurora-sidebar"><aside class="aurora-aside"><span class="aurora-kicker">COMMUNITY</span><h2><?= e($c['site'] ?? 'LiteBBS') ?></h2><p>分享经验，认真讨论，和志同道合的人一起建立有价值的社区。</p><?php if ($user): ?><a class="aurora-action" href="/new">发起新讨论 <span aria-hidden="true">→</span></a><?php else: ?><a class="aurora-action" href="/register">加入社区 <span aria-hidden="true">→</span></a><a class="aurora-login-link" href="/login">已有账号？登录</a><?php endif; ?></aside><aside class="aurora-categories"><div class="aurora-sidebar-heading"><h2>讨论分区</h2><a href="/">全部</a></div><nav class="aurora-category-list" aria-label="讨论分区"><?= $left ?></nav></aside><aside class="aurora-rules"><h2>社区公约</h2><p><span>01</span>友善交流，尊重不同观点</p><p><span>02</span>发布清晰且有价值的内容</p><p><span>03</span>拒绝广告与重复灌水</p></aside><?= extension_slot('sidebar.sections', ['path'=>$requestPath, 'user'=>$user]) ?></div></div>
  </main>
   <?= $theme_slots['footer_before'] ?? '' ?><?= $theme_slots['footer'] ?? '' ?>
  <footer class="aurora-footer"><div class="aurora-footer-inner"><div class="aurora-footer-brand"><span class="aurora-footer-mark" aria-hidden="true"><?= e(text_slice($c['site'] ?? 'L', 0, 1)) ?></span><span><?= e($c['site'] ?? 'LiteBBS') ?></span></div><span class="aurora-footer-note">保持好奇，认真交流。</span><a href="/" class="aurora-footer-home">返回首页 <span aria-hidden="true">↑</span></a></div></footer>
   <?= $theme_slots['body_end'] ?? '' ?>
   <?= $plugin_javascripts ?>
</body>
</html>
