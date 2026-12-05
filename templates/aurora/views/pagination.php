<?php
declare(strict_types=1);
$page = (int)($pagination['current_page'] ?? 1);
$more = !empty($pagination['has_more']);
$context = (string)($pagination['context'] ?? 'home');
$firstUrl = (string)($pagination['first_url'] ?? '/');
$nextUrl = (string)($pagination['next_url'] ?? '');
if ($page <= 1 && !$more) return;

// Numbered compatibility routes stop at page 25 in the framework. Rendering a
// higher number would produce a 404, so keep the window inside that bound and
// let the cursor "next" control handle deeper browsing.
$maxNumberedPage = 25;
$pages = [];
foreach (($pagination['pages'] ?? []) as $entry) {
    $number = (int)($entry['number'] ?? 0);
    if ($number < 1 || $number > $maxNumberedPage) continue;
    $pages[] = ['number'=>$number, 'url'=>(string)($entry['url'] ?? ''), 'current'=>!empty($entry['current'])];
}
$prevUrl = '';
foreach ($pages as $entry) {
    if ($entry['number'] === $page - 1) {
        $prevUrl = $entry['url'];
        break;
    }
}
?>
<nav class="pagination" aria-label="<?= $context === 'topic' ? '回复分页' : '主题分页' ?>">
  <?php if ($prevUrl !== ''): ?>
    <a class="pagination-prev" href="<?= e($prevUrl) ?>" rel="prev">上一页</a>
  <?php endif; ?>
  <?php if ($pages): ?>
    <span class="pagination-pages">
      <?php $previous = 0; foreach ($pages as $entry): ?>
        <?php if ($previous > 0 && $entry['number'] > $previous + 1): ?><span class="pagination-gap" aria-hidden="true">…</span><?php endif; ?>
        <?php if ($entry['current']): ?>
          <span aria-current="page"><?= $entry['number'] ?></span>
        <?php else: ?>
          <a class="pagination-page" href="<?= e($entry['url']) ?>"><?= $entry['number'] ?></a>
        <?php endif; ?>
        <?php $previous = $entry['number']; endforeach; ?>
    </span>
  <?php elseif ($page > 1): ?>
    <a class="pagination-prev" href="<?= e($firstUrl) ?>">第一页</a>
  <?php endif; ?>
  <?php if ($more && $nextUrl !== '' && $page < $maxNumberedPage): ?>
    <a class="pagination-next" href="<?= e($nextUrl) ?>" rel="next"><?= $context === 'topic' ? '更多回复' : '下一页' ?> ›</a>
  <?php endif; ?>
</nav>
