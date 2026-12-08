<?php
declare(strict_types=1);

$qxSite = (string)($c['site'] ?? 'LiteBBS');
$qxAccent = (string)($settings['accent'] ?? '#22d3ee');
$qxAccent2 = (string)($settings['accent_2'] ?? '#8b5cf6');
$qxSidebar = !array_key_exists('show_sidebar', $settings) || !empty($settings['show_sidebar']);
$qxInitial = e(text_slice($qxSite !== '' ? $qxSite : 'L', 0, 1));
$qxNotifications = 0;
$qxMessages = 0;
if ($user) {
    [$qxNotifications, $qxMessages] = unread_counts((int)$user['id']);
}
$qxNavCategory = preg_match('~^/(?:c/\d+|category-\d+)~', $requestPath) === 1;
?>
<!doctype html>
<html lang="<?= e($c['locale'] ?? 'zh-CN') ?>" data-theme="dark" style="--qx-accent:<?= e($qxAccent) ?>;--qx-accent-2:<?= e($qxAccent2) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="color-scheme" content="dark light">
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='9' fill='%23070b14'/%3E%3Cpath d='M16 6.5 24 11v9l-8 4.5L8 20v-9l8-4.5Z' fill='none' stroke='%2322d3ee' stroke-width='1.8'/%3E%3Ccircle cx='16' cy='15.5' r='3.2' fill='%238b5cf6'/%3E%3C/svg%3E" type="image/svg+xml">
  <script>(function(){try{var t=localStorage.getItem('qx-theme');if(t==='light'||t==='dark'){document.documentElement.setAttribute('data-theme',t);}}catch(e){}})();</script>
  <?= seo_head($isHomePage ? $qxSite : $title, $description, $indexable, $canonical, $c) ?>
  <?= $theme_assets ?>
  <?= $plugin_stylesheets ?>
  <?= $theme_slots['head'] ?? '' ?>
</head>
<body class="qx-body<?= $isHomePage ? ' qx-body-home' : '' ?><?= $qxNavCategory ? ' qx-body-category' : '' ?><?= $isTopicPage ? ' qx-body-topic' : '' ?>">
  <a class="qx-skip" href="#qx-main">跳到主要内容</a>

  <header class="qx-header">
    <div class="qx-header-inner">
      <a class="qx-brand" href="/" aria-label="<?= e($qxSite) ?> 首页">
        <span class="qx-brand-mark" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none"><path d="M12 2.6 20.2 7.2v9.6L12 21.4 3.8 16.8V7.2L12 2.6Z" stroke="currentColor" stroke-width="1.5"/><circle cx="12" cy="12" r="3" fill="currentColor"/></svg>
        </span>
        <span class="qx-brand-text"><b><?= e($qxSite) ?></b><em>QUANTUM FORUM</em></span>
      </a>

      <nav class="qx-nav" aria-label="主导航">
        <a href="/"<?= $isHomePage ? ' aria-current="page"' : '' ?>>广场</a>
        <a href="/search"<?= $requestPath === '/search' ? ' aria-current="page"' : '' ?>>发现</a>
        <?= $theme_slots['navigation'] ?? '' ?>
      </nav>

      <form class="qx-search" action="/search" method="get" role="search">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="6.4" stroke="currentColor" stroke-width="1.7"/><path d="m16 16 4.2 4.2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
        <label class="qx-visually-hidden" for="qx-search-input">搜索讨论</label>
        <input id="qx-search-input" name="q" type="search" maxlength="60" placeholder="搜索讨论 · 关键词" autocomplete="off">
        <kbd aria-hidden="true">↵</kbd>
      </form>

      <div class="qx-account">
        <button class="qx-icon-btn qx-theme-toggle" type="button" data-qx-theme-toggle aria-label="切换深浅色主题">
          <svg class="qx-icon-sun" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="4" stroke="currentColor" stroke-width="1.7"/><path d="M12 2.6v2.2M12 19.2v2.2M2.6 12h2.2M19.2 12h2.2M5.4 5.4l1.6 1.6M17 17l1.6 1.6M18.6 5.4 17 7M7 17l-1.6 1.6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
          <svg class="qx-icon-moon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20 14.4A8.4 8.4 0 0 1 9.6 4a8.4 8.4 0 1 0 10.4 10.4Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
        </button>

        <?php if ($user): ?>
          <a class="qx-icon-btn qx-bell" href="/me?tab=notifications" aria-label="通知<?= $qxNotifications ? '，'.$qxNotifications.' 条未读' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6.4 9.6a5.6 5.6 0 0 1 11.2 0c0 4 1.4 5.2 1.4 5.2H5s1.4-1.2 1.4-5.2Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M10 18a2.2 2.2 0 0 0 4 0" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
            <?php if ($qxNotifications > 0): ?><span class="qx-dot-badge"><?= $qxNotifications > 99 ? '99+' : $qxNotifications ?></span><?php endif; ?>
          </a>
          <a class="qx-icon-btn qx-mail" href="/messages" aria-label="私信<?= $qxMessages ? '，'.$qxMessages.' 条未读' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 6.5h16v11H4v-11Z" stroke="currentColor" stroke-width="1.6"/><path d="m4.6 7.2 7.4 6 7.4-6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
            <?php if ($qxMessages > 0): ?><span class="qx-dot-badge"><?= $qxMessages > 99 ? '99+' : $qxMessages ?></span><?php endif; ?>
          </a>
          <?php if (($user['role'] ?? '') === 'admin'): ?>
            <a class="qx-admin-link" href="/admin">管理</a>
          <?php endif; ?>
          <a class="qx-user" href="/me">
            <span class="qx-avatar" aria-hidden="true"><?php if (!empty($user['avatar_path'])): ?><img src="/avatar/<?= (int)$user['id'] ?>?v=<?= rawurlencode((string)$user['avatar_path']) ?>" alt=""><?php else: ?><?= e(text_slice((string)$user['username'], 0, 1)) ?><?php endif; ?></span>
            <span class="qx-user-name"><?= e($user['username']) ?></span>
          </a>
          <form class="qx-logout" method="post" action="/logout">
            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
            <button class="qx-icon-btn" type="submit" aria-label="退出登录">
              <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M14 5.5H7.5v13H14" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><path d="M12.5 12h8m0 0-3-3m3 3-3 3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
          </form>
        <?php else: ?>
          <a class="qx-login" href="/login">登录</a>
          <a class="qx-join" href="/register">加入社区</a>
        <?php endif; ?>
      </div>
    </div>
    <?= $theme_slots['header_after'] ?? '' ?>
  </header>

  <div class="qx-shell<?= $qxSidebar ? '' : ' qx-shell-wide' ?>">
    <main class="qx-main" id="qx-main" tabindex="-1">
      <?= $theme_slots['content_before'] ?? '' ?>
      <?= $body ?>
      <?= $theme_slots['content_after'] ?? '' ?>
    </main>

    <?php if ($qxSidebar): ?>
      <aside class="qx-side" aria-label="社区侧栏">
        <section class="qx-panel qx-panel-cta">
          <p class="qx-eyebrow"><span class="qx-pulse"></span>JOIN THE SIGNAL</p>
          <h2><?= e($qxSite) ?></h2>
          <p>在这里分享经验、提出真问题，与同频的人一起把想法推进下去。</p>
          <?php if ($user): ?>
            <a class="qx-btn qx-btn-primary" href="/new">发起讨论<span aria-hidden="true">→</span></a>
          <?php else: ?>
            <a class="qx-btn qx-btn-primary" href="/register">创建账号<span aria-hidden="true">→</span></a>
            <a class="qx-btn qx-btn-ghost" href="/login">已有账号登录</a>
          <?php endif; ?>
        </section>

        <section class="qx-panel">
          <div class="qx-panel-head"><h2>讨论分区</h2><a href="/">全部</a></div>
          <nav class="qx-cats" aria-label="讨论分区"><?= $left ?></nav>
        </section>

        <section class="qx-panel qx-panel-rules">
          <div class="qx-panel-head"><h2>社区公约</h2><span class="qx-mono">PROTOCOL</span></div>
          <ol class="qx-rules">
            <li><span>01</span>友善交流，尊重不同观点</li>
            <li><span>02</span>发布清晰且有价值的内容</li>
            <li><span>03</span>拒绝广告、灌水与重复刷屏</li>
          </ol>
        </section>

        <?= $theme_slots['sidebar'] ?? '' ?>
      </aside>
    <?php endif; ?>
  </div>

  <?= $theme_slots['footer_before'] ?? '' ?>
  <?= $theme_slots['footer'] ?? '' ?>

  <footer class="qx-footer">
    <div class="qx-footer-inner">
      <div class="qx-footer-brand">
        <span class="qx-brand-mark qx-brand-mark-sm" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none"><path d="M12 2.6 20.2 7.2v9.6L12 21.4 3.8 16.8V7.2L12 2.6Z" stroke="currentColor" stroke-width="1.5"/><circle cx="12" cy="12" r="3" fill="currentColor"/></svg>
        </span>
        <span><?= e($qxSite) ?></span>
      </div>
      <p class="qx-footer-note"><span class="qx-mono">© <?= date('Y') ?></span> · 保持好奇，持续构建。</p>
      <a class="qx-footer-top" href="#qx-main">回到顶部<span aria-hidden="true">↑</span></a>
    </div>
  </footer>

  <?= $plugin_javascripts ?>
  <?= $theme_slots['body_end'] ?? '' ?>
</body>
</html>
