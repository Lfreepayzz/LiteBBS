<?php
declare(strict_types=1);

$qxTopic = is_array($topic ?? null) ? $topic : [];
$qxPosts = is_array($posts ?? null) ? $posts : [];
$qxReplies = (int)($qxTopic['reply_count'] ?? 0);
$qxViews = (int)($qxTopic['view_count'] ?? 0);
$qxLocked = !empty($qxTopic['is_locked']);
?>
<div class="qx-progress" aria-hidden="true"><span data-qx-progress></span></div>

<div class="qx-thread-bar">
  <a class="qx-back" href="/c/<?= (int)($qxTopic['category_id'] ?? 0) ?>">
    <span aria-hidden="true">←</span><?= e((string)($qxTopic['category'] ?? '返回分区')) ?>
  </a>
  <div class="qx-thread-stats">
    <span class="qx-stat"><b><?= $qxReplies ?></b>回复</span>
    <span class="qx-stat"><b><?= $qxViews ?></b>浏览</span>
    <span class="qx-stat qx-stat-page"><b><?= count($qxPosts) ?></b>本页楼层</span>
    <button class="qx-btn qx-btn-mini" type="button" data-qx-copy>复制链接</button>
  </div>
</div>

<?php if ($qxLocked): ?>
  <div class="qx-notice" role="status"><span aria-hidden="true">◈</span>该主题已锁定，历史内容仍可阅读。</div>
<?php endif; ?>

<article class="qx-thread">
  <?= $content ?>
</article>
