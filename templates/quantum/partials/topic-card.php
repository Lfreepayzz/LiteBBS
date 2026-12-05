<?php
declare(strict_types=1);

$qxTopic = is_array($topic ?? null) ? $topic : [];
$qxShowCategory = !empty($show_category);
$qxReplies = (int)($qxTopic['reply_count'] ?? 0);
$qxViews = (int)($qxTopic['view_count'] ?? 0);
$qxCreated = (string)($qxTopic['created_at'] ?? '');
$qxReplyAt = (string)($qxTopic['reply_created_at'] ?? '');
$qxReplyUser = (string)($qxTopic['reply_username'] ?? '');
$qxDatetime = static fn(string $value): string => $value === '' ? '' : str_replace(' ', 'T', substr($value, 0, 19));
?>
<article class="qx-card<?= !empty($qxTopic['is_pinned']) ? ' is-pinned' : '' ?>" data-topic-id="<?= (int)($qxTopic['id'] ?? 0) ?>">
  <span class="qx-card-avatar" aria-hidden="true"><?= e(text_slice((string)($qxTopic['username'] ?? '?'), 0, 1)) ?></span>
  <div class="qx-card-main">
    <div class="qx-card-top">
      <?php if ($qxShowCategory && !empty($qxTopic['category'])): ?>
        <a class="qx-chip" href="/c/<?= (int)($qxTopic['category_id'] ?? 0) ?>"><?= e($qxTopic['category']) ?></a>
      <?php endif; ?>
      <?php if (!empty($qxTopic['is_pinned'])): ?><span class="qx-badge">置顶</span><?php endif; ?>
    </div>
    <h2 class="qx-card-title"><a href="/t/<?= (int)($qxTopic['id'] ?? 0) ?>"><?= e((string)($qxTopic['title'] ?? '')) ?></a></h2>
    <div class="qx-card-meta">
      <a class="qx-author" href="/u/<?= rawurlencode((string)($qxTopic['username'] ?? '')) ?>"><?= e((string)($qxTopic['username'] ?? '')) ?></a>
      <?php if ($qxCreated !== ''): ?>
        <span class="qx-sep" aria-hidden="true"></span>
        <time datetime="<?= e($qxDatetime($qxCreated)) ?>" title="<?= e(substr($qxCreated, 0, 16)) ?>"><?= e(relative_time_label($qxCreated)) ?></time>
      <?php endif; ?>
      <span class="qx-views"><?= $qxViews ?> 浏览</span>
      <?php if ($qxReplies > 0 && $qxReplyUser !== '' && $qxReplyAt !== ''): ?>
        <span class="qx-sep" aria-hidden="true"></span>
        <span class="qx-last">最后回复 <b><?= e($qxReplyUser) ?></b> · <?= e(relative_time_label($qxReplyAt)) ?></span>
      <?php endif; ?>
    </div>
  </div>
  <a class="qx-card-replies" href="/t/<?= (int)($qxTopic['id'] ?? 0) ?>#replies" aria-label="<?= $qxReplies ?> 条回复">
    <b><?= $qxReplies ?></b><span>回复</span>
  </a>
</article>
