<?php
declare(strict_types=1);

$qxTopics = is_array($topics ?? null) ? $topics : [];
$qxSlotContext = ['topics' => $qxTopics, 'viewer' => $viewer, 'next_page' => null];
?>
<?= extension_slot('home.feed.before', $qxSlotContext) ?>

<section class="qx-feed" aria-label="主题列表">
  <?php if (!$qxTopics): ?>
    <div class="qx-empty">
      <span class="qx-empty-mark" aria-hidden="true">◇</span>
      <h2>还没有讨论</h2>
      <p>成为第一个开启话题的人。</p>
      <a class="qx-btn qx-btn-primary" href="<?= $viewer ? '/new' : '/login' ?>"><?= $viewer ? '发布主题' : '登录后发布' ?> →</a>
    </div>
  <?php else: ?>
    <?php foreach ($qxTopics as $qxTopic): ?>
      <?= $partials->render('topic-card', ['topic' => $qxTopic, 'viewer' => $viewer, 'context' => 'home', 'show_category' => true]) ?>
    <?php endforeach; ?>
  <?php endif; ?>
</section>

<?= extension_slot('home.feed.after', $qxSlotContext) ?>

<?= $pagination ?>
