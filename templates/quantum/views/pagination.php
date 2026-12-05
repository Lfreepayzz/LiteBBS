<?php
declare(strict_types=1);

$qxPage = (int)($pagination['current_page'] ?? 1);
$qxMore = !empty($pagination['has_more']);
$qxContext = (string)($pagination['context'] ?? 'home');
$qxFirstUrl = (string)($pagination['first_url'] ?? '/');
$qxNextUrl = (string)($pagination['next_url'] ?? '');
if ($qxPage <= 1 && !$qxMore) {
    return;
}

// The framework's numbered compatibility routes stop at page 25; anything
// above that would 404, so keep the window inside the bound and let the cursor
// "next" control handle deeper browsing.
$qxMaxNumbered = 25;
$qxPages = [];
foreach (($pagination['pages'] ?? []) as $qxEntry) {
    $qxNumber = (int)($qxEntry['number'] ?? 0);
    if ($qxNumber < 1 || $qxNumber > $qxMaxNumbered) {
        continue;
    }
    $qxPages[] = ['number' => $qxNumber, 'url' => (string)($qxEntry['url'] ?? ''), 'current' => !empty($qxEntry['current'])];
}
$qxPrevUrl = '';
foreach ($qxPages as $qxEntry) {
    if ($qxEntry['number'] === $qxPage - 1) {
        $qxPrevUrl = $qxEntry['url'];
        break;
    }
}
?>
<nav class="pagination qx-pagination" aria-label="<?= $qxContext === 'topic' ? '回复分页' : '主题分页' ?>">
  <?php if ($qxPrevUrl !== ''): ?>
    <a class="pagination-prev" href="<?= e($qxPrevUrl) ?>" rel="prev">← 上一页</a>
  <?php elseif ($qxPage > 1 && !$qxPages): ?>
    <a class="pagination-prev" href="<?= e($qxFirstUrl) ?>">第一页</a>
  <?php endif; ?>

  <?php if ($qxPages): ?>
    <span class="pagination-pages">
      <?php $qxPrevious = 0; foreach ($qxPages as $qxEntry): ?>
        <?php if ($qxPrevious > 0 && $qxEntry['number'] > $qxPrevious + 1): ?><span class="pagination-gap" aria-hidden="true">…</span><?php endif; ?>
        <?php if ($qxEntry['current']): ?>
          <span class="pagination-current" aria-current="page"><?= $qxEntry['number'] ?></span>
        <?php else: ?>
          <a class="pagination-page" href="<?= e($qxEntry['url']) ?>"><?= $qxEntry['number'] ?></a>
        <?php endif; ?>
        <?php $qxPrevious = $qxEntry['number']; endforeach; ?>
    </span>
  <?php endif; ?>

  <?php if ($qxMore && $qxNextUrl !== '' && $qxPage < $qxMaxNumbered): ?>
    <a class="pagination-next" href="<?= e($qxNextUrl) ?>" rel="next"><?= $qxContext === 'topic' ? '更多回复' : '下一页' ?> →</a>
  <?php endif; ?>
</nav>
