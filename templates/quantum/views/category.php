<?php
declare(strict_types=1);

$qxCategory = is_array($category ?? null) ? $category : [];
$qxTopics = is_array($topics ?? null) ? $topics : [];
$qxTitle = (string)($qxCategory['title'] ?? '讨论分区');
$qxSlotContext = ['category' => $qxCategory, 'topics' => $qxTopics, 'viewer' => $viewer, 'next_page' => null];
?>
<section class="qx-page-head">
  <nav class="qx-crumbs" aria-label="面包屑">
    <a href="/">广场</a><span aria-hidden="true">/</span><strong><?= e($qxTitle) ?></strong>
  </nav>
  <p class="qx-eyebrow"><span class="qx-pulse"></span>SPACE / <?= e($qxTitle) ?></p>
  <h1><?= e($qxTitle) ?></h1>
  <?php if (!empty($qxCategory['description'])): ?>
    <p class="qx-page-desc"><?= e($qxCategory['description']) ?></p>
  <?php endif; ?>
  <div class="qx-page-actions">
    <a class="qx-btn qx-btn-primary" href="<?= $viewer ? '/new' : '/login' ?>"><?= $viewer ? '在本区发帖' : '登录后发帖' ?><span aria-hidden="true">→</span></a>
    <a class="qx-btn qx-btn-ghost" href="/">全部讨论</a>
  </div>
</section>

<?= extension_slot('category.header.after', $qxSlotContext) ?>
<?= extension_slot('category.feed.before', $qxSlotContext) ?>

<section class="qx-feed" aria-label="<?= e($qxTitle) ?> 主题列表">
  <?php if (!$qxTopics): ?>
    <div class="qx-empty">
      <span class="qx-empty-mark" aria-hidden="true">◇</span>
      <h2>这个分区还很安静</h2>
      <p>发布第一个主题，开启讨论。</p>
      <a class="qx-btn qx-btn-primary" href="<?= $viewer ? '/new' : '/login' ?>"><?= $viewer ? '发布主题' : '登录后发布' ?> →</a>
    </div>
  <?php else: ?>
    <?php foreach ($qxTopics as $qxTopic): ?>
      <?= $partials->render('topic-card', ['topic' => $qxTopic, 'viewer' => $viewer, 'context' => 'category', 'show_category' => false]) ?>
    <?php endforeach; ?>
  <?php endif; ?>
</section>

<?= extension_slot('category.feed.after', $qxSlotContext) ?>

<?= $pagination ?>
