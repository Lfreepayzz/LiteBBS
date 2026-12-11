<?php
declare(strict_types=1);

$page = (int)($pagination['current_page'] ?? 1);
$more = !empty($pagination['has_more']);
$context = (string)($pagination['context'] ?? 'home');
$firstUrl = (string)($pagination['first_url'] ?? '/');
$pages = [];
foreach ((array)($pagination['pages'] ?? []) as $item) {
    if (is_array($item) && isset($item['number'], $item['url'])) {
        $pages[] = ['number'=>(int)$item['number'], 'url'=>(string)$item['url'], 'current'=>!empty($item['current'])];
    }
}
if (count($pages) <= 1 && !$more) return;
$prevUrl = '';
$nextUrl = '';
foreach ($pages as $item) {
    if ($item['number'] === $page - 1) $prevUrl = $item['url'];
    if ($item['number'] === $page + 1) $nextUrl = $item['url'];
}
if ($nextUrl === '' && $more) $nextUrl = (string)($pagination['next_url'] ?? '');
?>
<nav class="pagination" aria-label="<?= $context === 'topic' ? '回复分页' : '主题分页' ?>">
  <?php if ($page > 1 && $prevUrl !== ''): ?><a class="pagination-step" href="<?= e($prevUrl) ?>" rel="prev">上一页</a><?php endif; ?>
  <?php if ($pages): ?>
    <?php $previous = 0; foreach ($pages as $item): ?>
      <?php if ($previous > 0 && $item['number'] > $previous + 1): ?><span class="pagination-gap" aria-hidden="true">…</span><?php endif; ?>
      <?php if ($item['current']): ?>
        <span aria-current="page"><?= $item['number'] ?></span>
      <?php else: ?>
        <a href="<?= e($item['url']) ?>"><?= $item['number'] ?></a>
      <?php endif; ?>
      <?php $previous = $item['number']; endforeach; ?>
  <?php elseif ($page > 1): ?>
    <a href="<?= e($firstUrl) ?>">第一页</a>
  <?php endif; ?>
  <?php if ($nextUrl !== ''): ?><a class="pagination-step" href="<?= e($nextUrl) ?>" rel="next">下一页</a><?php endif; ?>
</nav>
