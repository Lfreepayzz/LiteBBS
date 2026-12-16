<?php
declare(strict_types=1);

$context = $pagination['context'];
$page = (int)($pagination['current_page'] ?? 1);
$first = (string)$pagination['first_url'];
$pageCount = (int)($pagination['page_count'] ?? 0);
$more = !empty($pagination['has_more']);
$pages = [];
foreach ((array)($pagination['pages'] ?? []) as $item) {
    if (is_array($item) && isset($item['number'], $item['url'])) {
        $pages[] = ['number' => (int)$item['number'], 'url' => (string)$item['url'], 'current' => !empty($item['current'])];
    }
}
if (!$more && $page <= 1 && count($pages) <= 1) return;
$prevUrl = null;
foreach ($pages as $item) {
    if ($item['number'] === $page - 1) {
        $prevUrl = $item['url'];
        break;
    }
}
$prevUrl ??= $first;
$lastNumber = $pages ? $pages[count($pages) - 1]['number'] : 0;
?>
<nav id="pagination" class="pagination" aria-label="<?= $context === 'topic' ? '回复分页' : '主题分页' ?>">
  <?php if ($page > 1): ?>
    <a class="extend prev" href="<?= e($prevUrl) ?>" rel="prev" aria-label="上一页"><span class="extend-icon" aria-hidden="true">‹</span><span class="extend-label">上一页</span></a>
  <?php endif; ?>
  <span class="pagination-pages">
    <?php if ($pages && $pages[0]['number'] > 1): ?><span class="page-dots" aria-hidden="true">…</span><?php endif; ?>
    <?php $previous = 0; ?>
    <?php foreach ($pages as $item): ?>
      <?php if ($previous > 0 && $item['number'] > $previous + 1): ?><span class="page-dots" aria-hidden="true">…</span><?php endif; ?>
      <?php if ($item['current']): ?>
        <span class="page-number current" aria-current="page"><?= $item['number'] ?></span>
      <?php else: ?>
        <a class="page-number" href="<?= e($item['url']) ?>"><?= $item['number'] ?></a>
      <?php endif; ?>
      <?php $previous = $item['number']; ?>
    <?php endforeach; ?>
    <?php if ($lastNumber > 0 && $lastNumber < $pageCount): ?><span class="page-dots" aria-hidden="true">…</span><?php endif; ?>
  </span>
  <?php if ($more): ?>
    <a class="extend next" href="<?= e($pagination['next_url']) ?>" rel="next" aria-label="下一页"><span class="extend-label">下一页</span><span class="extend-icon" aria-hidden="true">›</span></a>
  <?php endif; ?>
</nav>
