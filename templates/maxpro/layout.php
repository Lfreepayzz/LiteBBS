<?php
declare(strict_types=1);

$site = $c['site'] ?? 'LiteBBS';
if (is_array($user ?? null)) CMX_Ref::capture($user);
$cmxFlash = cmx_flash_render();
$isCategoryPage = preg_match('~^/(?:c/[0-9]+|category-[0-9]+)~', $requestPath) === 1
    || strpos($body, '<p class="eyebrow">SPACE / ') !== false;
$isHomeFeed = $isHomePage || preg_match('~^/forum-(?:[2-9]|[1-9][0-9]+)$~D', $requestPath) === 1;
$isFeedPage = ($isHomeFeed || $isCategoryPage) && $indexable;
preg_match_all('~<a class="nav-item(?: active)?" href="(/c/[0-9]+)"><span>([^<]*)</span></a>~', $left, $categories, PREG_SET_ORDER);
$slotContext = ['path'=>$requestPath, 'user'=>$user];
$pageContext = $slotContext + ['title'=>$title, 'is_admin'=>false];
$assets = '/templates/'.rawurlencode(basename(__DIR__)).'/assets/';
// shop.css is scoped to commerce surfaces in theme.json; custom store routes
// (/vip, /shop/*) resolve to the generic "all" surface, so link it here.
$cmxShopCss = '';
if (function_exists('theme_asset_surface') && theme_asset_surface((string)$requestPath) === 'all'
    && preg_match('~^/(?:vip|shop)(?:/|$)~', (string)$requestPath) === 1
    && is_file(__DIR__.'/assets/shop.css')) {
    $cmxShopCss = '<link rel="stylesheet" href="/theme-assets/'.rawurlencode(basename(__DIR__)).'/shop.css?v='.e(asset_version(__DIR__.'/assets/shop.css')).'">';
}

$siteDays = null;
$coverIndex = 0;
$unreadTotal = 0;
if ($user && function_exists('unread_counts')) {
    try { $uc = unread_counts((int)$user['id']); $unreadTotal = (int)($uc[0] ?? 0) + (int)($uc[1] ?? 0); } catch (\Throwable $e) { $unreadTotal = 0; }
}
if ($isFeedPage) {
    if ($isCategoryPage && strpos($body, '<section class="topic-feed') === false
        && preg_match('~<article class="topic topic-feed-item~', $body)) {
        $body = preg_replace('~(?=<article class="topic topic-feed-item)~', '<section class="topic-feed topic-grid" aria-label="主题列表">', $body, 1);
        $body = preg_replace('~(</article>)(?!.*</article>)~s', '$1</section>', $body);
    }
    if ($isCategoryPage) {
        $body = preg_replace_callback(
            '~<p class="eyebrow">SPACE / [^<]*</p>\s*<h1>([^<]*)</h1>(?:\s*<p>([^<]*)</p>)?~',
            static function (array $m): string {
                $desc = trim((string)($m[2] ?? ''));
                return '<header class="cmx-cat-hero">'
                    .'<div class="cmx-cat-text"><span class="cmx-cat-kicker">讨论分区</span>'
                    .'<h1>'.$m[1].'</h1>'.($desc !== '' ? '<p>'.$desc.'</p>' : '')
                    .'</div></header>';
            },
            $body,
            1
        ) ?? $body;
    }

    if ($isHomeFeed) {
        $startDate = trim($settings['site_start_date'] ?? '');
        if (preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $startDate, $dateParts)
            && checkdate((int)$dateParts[2], (int)$dateParts[3], (int)$dateParts[1])) {
            $start = new DateTimeImmutable($startDate);
            $today = new DateTimeImmutable('today');
            if ($start <= $today) $siteDays = $start->diff($today)->days;
        }
        $body = str_replace('<section class="topic-feed" aria-label="主题列表">', '<section class="topic-feed topic-grid" aria-label="主题列表">', $body);
    }

    $feedStyle = (string)($settings['feed_style'] ?? 'icon');
    if (!in_array($feedStyle, ['icon', 'cover'], true)) $feedStyle = 'icon';

    // Both list styles rewrite the same core-rendered card shell; keep one
    // pattern so a core markup tweak only has to be followed in one place.
    $feedCardPattern = '~<article class="topic topic-feed-item( is-pinned)?"[^>]*\bdata-topic-id="([0-9]+)"[^>]*>'
        .'(<span class="topic-avatar"[^>]*>[^<]*</span>)'
        .'<div class="topic-feed-main"><h2>(<a href="([^"]+)">[^<]*</a>)((?:(?!</h2>).)*)</h2>'
        .'<div class="topic-feed-meta">((?:(?!</?div\b|</article>).)*)</div></div>'
        .'(<a class="topic-replies"[^>]*>(?:(?!</a>|</article>).)*</a>)</article>~s';

    if ($feedStyle === 'cover') {
        $feedMedia = [];
        if (function_exists('h') && preg_match_all('~<article class="topic topic-feed-item(?: is-pinned)?"[^>]*\bdata-topic-id="([0-9]+)"~', $body, $feedIdMatches)) {
            $feedIds = array_values(array_unique(array_map('intval', $feedIdMatches[1])));
            if ($feedIds) {
                $inList = implode(',', $feedIds);
                if (class_exists('CMX_Db')) CMX_Db::ensure();
                try {
                    // 付费/VIP/登录可见的主题不得把正文摘录投放到公开列表；
                    // 只抓前 1200 字节，避免把整篇 body_html 从 DB 拉进 PHP。
                    $mediaRows = h('SELECT p.topic_id, SUBSTR(p.body_html,1,1200) AS body_html FROM posts p'
                        .' LEFT JOIN cmx_topic_meta m ON m.topic_id=p.topic_id'
                        .' WHERE p.status="normal"'
                        .' AND (m.topic_id IS NULL OR (m.price_cents=0 AND m.pay_mode="free"))'
                        .' AND p.id IN ('
                        .'SELECT MIN(p2.id) FROM posts p2 WHERE p2.status="normal" AND p2.topic_id IN ('.$inList.') GROUP BY p2.topic_id)')->fetchAll();
                    foreach ($mediaRows as $mediaRow) {
                        $tid = (int)$mediaRow['topic_id'];
                        $html = (string)$mediaRow['body_html'];
                        $cover = '';
                        if (preg_match('~<img\b[^>]*\bdata-src\s*=\s*["\']([^"\']+)["\']~i', $html, $imgMatch)
                            || preg_match('~<img\b[^>]*\bsrc\s*=\s*["\']([^"\']+)["\']~i', $html, $imgMatch)) {
                            $cover = $imgMatch[1];
                        }
                        // 隐藏标签的正文属于登录/回复/购买后才可见的内容，
                        // 截断前必须移除；未闭合的开标签（1200 字节截断）连同剩余内容一并丢弃。
                        $html = preg_replace(
                            ['~\[(rihide|wm_login|wm_reply)\b[^\]]*\].*?(?:\[/\1\]|$)~is', '~\[/?(?:rihide|wm_login|wm_reply)\b[^\]]*\]~i'],
                            '',
                            $html
                        );
                        $text = trim(preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                        $excerpt = '';
                        if ($text !== '') {
                            $excerpt = function_exists('mb_substr')
                                ? (mb_strlen($text) > 160 ? mb_substr($text, 0, 160).'…' : $text)
                                : (strlen($text) > 160 ? substr($text, 0, 160).'…' : $text);
                        }
                        $feedMedia[$tid] = ['cover' => $cover, 'excerpt' => e($excerpt)];
                    }
                } catch (\Throwable $e) {
                    $feedMedia = [];
                }
            }
        }

        $body = preg_replace_callback(
            $feedCardPattern,
            static function (array $card) use ($assets, &$coverIndex, $feedMedia): string {
                [, $pinned, $topicId, $avatar, $titleLink, $topicUrl, $titleSuffix, $meta, $replies] = $card;
                $loading = $coverIndex++ < 2 ? 'eager' : 'lazy';
                $topicId = (int)$topicId;
                $media = $feedMedia[$topicId] ?? null;
                $coverClass = 'post-bg';
                if ($media !== null && $media['cover'] !== '') {
                    $coverAttr = 'src="'.e($media['cover']).'"';
                } else {
                    $coverAttr = 'src="'.e($assets.'default_cover.jpg').'"';
                    $coverClass .= ' cover-hue-'.($topicId % 12);
                }
                $excerptHtml = ($media !== null && $media['excerpt'] !== '') ? '<div class="content">'.$media['excerpt'].'</div>' : '';
                $plainTitle = trim(preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags($titleLink), ENT_QUOTES, 'UTF-8')));
                $hitLabel = e($plainTitle !== '' ? $plainTitle : '查看帖子');
                return '<article class="topic topic-feed-item recent-post-item feed-cover'.$pinned.'" data-topic-id="'.$topicId.'">'
                    .'<a class="feed-card-hit" href="'.e($topicUrl).'" tabindex="-1" aria-label="'.$hitLabel.'"></a>'
                    .'<a class="post_cover left" href="'.e($topicUrl).'" tabindex="-1" aria-label="'.$hitLabel.'">'
                    .'<img class="'.$coverClass.'" '.$coverAttr.' alt="" loading="'.$loading.'"></a>'
                    .$avatar.'<div class="topic-feed-main recent-post-info"><h2 class="article-title">'.$titleLink.$titleSuffix.'</h2>'
                    .$excerptHtml
                    .'<div class="topic-feed-meta article-meta-wrap">'.$meta.$replies.'</div></div></article>';
            },
            $body
        ) ?? $body;
        $body = str_replace('<section class="topic-feed topic-grid"', '<section class="topic-feed topic-grid feed-cover-grid"', $body);
        $body = str_replace('<section class="topic-feed"', '<section class="topic-feed feed-cover-grid"', $body);
    } else {
    $thumbHue = 0;
    $body = preg_replace_callback(
        $feedCardPattern,
        static function (array $card) use (&$thumbHue, $isCategoryPage, $isHomeFeed, $title): string {
            [, $pinned, $topicId, $avatar, $titleLink, $topicUrl, $titleSuffix, $meta, $replies] = $card;
            $topicId = (int)$topicId;

            $thumbCat = '';
            if (preg_match('~<a class="topic-category"[^>]*>([^<]*)</a>~', $meta, $thumbCatMatch)) {
                $thumbCatName = trim(html_entity_decode($thumbCatMatch[1], ENT_QUOTES, 'UTF-8'));
                if ($thumbCatName !== '') $thumbCat = '<span class="feed-thumb-cat">'.e($thumbCatName).'</span>';
            } elseif ($isCategoryPage && !$isHomeFeed) {
                // Category feeds omit the category link from each item's meta, so
                // fall back to the page category to keep the card identical to home.
                $thumbCatName = trim(html_entity_decode((string)$title, ENT_QUOTES, 'UTF-8'));
                if ($thumbCatName !== '') $thumbCat = '<span class="feed-thumb-cat">'.e($thumbCatName).'</span>';
            }

            $pinnedBadge = preg_match('~<span class="topic-pinned">.*?</span>~', $meta, $pinMatch) ? $pinMatch[0] : '';
            $author = preg_match('~<a class="topic-author"[^>]*>.*?</a>~s', $meta, $authorMatch) ? $authorMatch[0] : '';
            $created = preg_match('~<time class="topic-created[^"]*"[^>]*>[^<]*</time>~', $meta, $timeMatch) ? $timeMatch[0] : '';
            $views = '';
            if (preg_match('~<span class="topic-views"[^>]*>(?:<i[^>]*></i>)?([0-9]+)</span>~', $meta, $viewsMatch)) {
                $views = '<span class="topic-views" aria-label="'.$viewsMatch[1].' 次浏览">'.$viewsMatch[1].' 浏览</span>';
            }
            $rest = preg_replace([
                '~<a class="topic-category"[^>]*>.*?</a>~s',
                '~<span class="topic-pinned">.*?</span>~s',
                '~<a class="topic-author"[^>]*>.*?</a>~s',
                '~<span class="topic-views"[^>]*>.*?</span>~s',
                '~<time class="topic-created[^"]*"[^>]*>.*?</time>~s',
            ], '', $meta);
            $rest = trim((string)$rest);

            $avatarHtml = str_replace('class="topic-avatar"', 'class="topic-avatar feed-avatar"', $avatar);
            $thumbUrl = e($topicUrl);
            $plainTitle = trim(preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags($titleLink), ENT_QUOTES, 'UTF-8')));
            $hitLabel = e($plainTitle !== '' ? $plainTitle : '查看帖子');
            return '<article class="topic topic-feed-item recent-post-item'.$pinned.'" data-topic-id="'.$topicId.'">'
                .'<a class="feed-card-hit" href="'.e($topicUrl).'" tabindex="-1" aria-label="'.$hitLabel.'"></a>'
                .'<a class="feed-thumb is-hue-'.($thumbHue++ % 8).'" href="'.$thumbUrl.'" tabindex="-1" aria-label="'.$hitLabel.'">'
                .$thumbCat
                .'<svg class="feed-thumb-icon" viewBox="0 0 24 24" aria-hidden="true">'
                .'<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2Z"/>'
                .'<path d="M8 9.2h8M8 12.8h5"/></svg>'
                .'</a>'
                .'<div class="topic-feed-main recent-post-info">'
                .'<h2 class="article-title">'.$titleLink.$titleSuffix.'</h2>'
                .'<div class="topic-feed-meta article-meta-wrap">'.$avatarHtml.$pinnedBadge.$author.$created.$views.$rest.'</div>'
                .'</div>'.$replies.'</article>';
        },
        $body
    ) ?? $body;
    }
}

$hasPostHero = $isTopicPage && preg_match(
    '~\A<header\b([^>]*\bclass="[^"]*\btopic-page-heading\b[^"]*"[^>]*)><div class="topic-heading-topline">'
    .'(<a class="topic-category"[^>]*>[^<]*</a>)(<span class="topic-state(?: is-locked)?">[^<]*</span>)</div>'
    .'<div class="topic-title-row"><h1>([^<]*)</h1>((?:<a class="post-edit"[^>]*>[^<]*</a>)?)</div>'
    .'<div class="topic-page-meta">(.*?)</div>~s',
    $body,
    $postHeading
) === 1;
$postTopicId = '';
if ($hasPostHero && preg_match('~\bdata-topic-id="([0-9]+)"~', $postHeading[1], $postTopicIdMatch)) {
    $postTopicId = $postTopicIdMatch[1];
}
$postTagsHtml = '';
if ($postTopicId !== '' && function_exists('cmx_topic_tags_load')) {
    try { $postTags = cmx_topic_tags_load((int)$postTopicId); } catch (\Throwable $e) { $postTags = []; }
    if ($postTags) {
        $postTagsHtml = '<div class="topic-tags" aria-label="标签">';
        foreach ($postTags as $postTag) $postTagsHtml .= '<span class="topic-tag">#'.e($postTag).'</span>';
        $postTagsHtml .= '</div>';
    }
}
$postToc = [];
if ($hasPostHero) {
    [, , $postCategory, $postState, $postTitle, $postEdit, $postMeta] = $postHeading;
    $postTimes = [];
    $postStats = preg_replace_callback('~<time\b[^>]*>[^<]*</time>~', static function (array $date) use (&$postTimes): string {
        $postTimes[] = $date[0];
        return '';
    }, $postMeta);
    // The author block must lead the meta line (username before the date);
    // pull it out of the stat remainder and print it ahead of the publish time.
    $postAuthor = '';
    if (preg_match('~<span class="topic-owner-avatar"[^>]*>[^<]*</span>\s*<a\b[^>]*>[^<]*</a>~', $postStats, $postAuthorMatch)) {
        $postAuthor = $postAuthorMatch[0];
        $postStats = preg_replace('~<span class="topic-owner-avatar"[^>]*>[^<]*</span>\s*<a\b[^>]*>[^<]*</a>~', '', $postStats, 1) ?? $postStats;
    }
    // Publish time sits next to the author; "最近更新" times trail the stats.
    $postDates = (string)($postTimes[0] ?? '');
    $postUpdatedDates = implode('', array_slice($postTimes, 1));
    $postRemainder = substr($body, strlen($postHeading[0]));
    $postActions = '';
    if (preg_match('~<div class="topic-actions">(?=<form method="post" action="/topic/[0-9]+/bookmark")((?:(?!</div>|</header>).)*)</div>(?=</header>)~s', $postRemainder, $actions, PREG_OFFSET_CAPTURE)) {
        $postActions = $actions[1][0];
        $postRemainder = substr_replace($postRemainder, '', $actions[0][1], strlen($actions[0][0]));
    }
    $body = str_starts_with($postRemainder, '</header>')
        ? substr($postRemainder, strlen('</header>'))
        : '<header'.$postHeading[1].'>'.$postRemainder;

    $cmxPanelHtml = '';
    if ($postTopicId !== '' && function_exists('cmx_topic_meta')) {
        $cmxTopic = h('SELECT t.id,t.user_id,t.category_id,t.title,t.is_locked,t.status,u.username,c.title AS category FROM topics t JOIN users u ON u.id=t.user_id JOIN categories c ON c.id=t.category_id WHERE t.id=? AND t.status="normal"', [(int)$postTopicId])->fetch();
        if (is_array($cmxTopic)) {
            $cmxMeta = cmx_topic_meta((int)$cmxTopic['id']);
            $cmxViewer = is_array($user ?? null) ? $user : null;
            $cmxPanelHtml = cmx_topic_access_panel($cmxTopic, $cmxMeta, $cmxViewer);
            // A free topic without a resource panel, shortcode markup or images
            // would be rewritten byte-for-byte by the article pass.
            if ($cmxPanelHtml !== '' || str_contains($body, '[') || stripos($body, '<img') !== false) {
                $renderedArticles = preg_replace_callback(
                    '~<article class="post (post-original|post-reply)" id="p([0-9]+)">(?<head>(?:(?!<div class="body">).)*?)<div class="body">(?<content>(?&dc))</div>(?(DEFINE)(?<dc>(?:[^<]++|<(?!/?div\b)|<div\b[^>]*>(?&dc)</div>)*))~s',
                    static function (array $post) use ($cmxTopic, $cmxMeta, $cmxViewer, $cmxPanelHtml): string {
                        $html = $post['content'];
                        if ($post[1] === 'post-original') {
                            $html = cmx_post_body(['id' => (int)$post[2], 'body_html' => $html], $cmxTopic + ['original_post_id' => (int)$post[2]], $cmxViewer, $cmxMeta);
                        } else {
                            $html = cmx_content_image_dimensions(CMX_Shortcode::render($html, [
                                'topic' => $cmxTopic,
                                'viewer' => $cmxViewer,
                                'meta' => $cmxMeta,
                                'entitled' => cmx_can_access($cmxTopic, $cmxMeta, $cmxViewer),
                                'replied' => $cmxViewer && str_contains($html, '[wm_reply]') ? cmx_replied((int)$cmxTopic['id'], (int)$cmxViewer['id']) : false,
                            ]));
                        }
                        return '<article class="post '.$post[1].'" id="p'.$post[2].'">'.$post['head'].'<div class="body">'.$html.'</div>'.($post[1] === 'post-original' ? $cmxPanelHtml : '');
                    },
                    $body
                );
                if ($renderedArticles !== null) {
                    $body = $renderedArticles;
                } else {
                    // PCRE limit hit (e.g. backtrack/JIT stack): fail closed so
                    // gated shortcode bodies are hidden instead of printed raw.
                    $body = preg_replace('~\[(rihide|wm_login|wm_reply)\b[^\]]*\].*?(?:\[/\1\]|$)~is', '<div class="cmx-locked">内容暂时无法显示，请刷新重试</div>', $body) ?? $body;
                }
                if ($cmxPanelHtml !== '' && !str_contains($body, $cmxPanelHtml)) {
                    if (($articleEnd = strpos($body, '</article>')) !== false) {
                        $body = substr_replace($body, $cmxPanelHtml, $articleEnd, 0);
                    } else {
                        $body .= $cmxPanelHtml;
                    }
                }
            }
        }
    }

    if (preg_match('~<article class="post post-original" id="(p[0-9]+)"><div class="body">(?<content>(?&div_content))</div>(?(DEFINE)(?<div_content>(?:[^<]++|<(?!/?div\b|/article\b)|<div\b[^>]*>(?&div_content)</div>)*))~i', $body, $firstPost, PREG_OFFSET_CAPTURE)) {
        [$content, $contentOffset] = $firstPost['content'];
        $content = preg_replace_callback('~<h([2-6])\b((?:"[^"]*"|\'[^\']*\'|[^\'"<>])*)>(.*?)</h\1>~is', static function (array $heading) use (&$postToc, $firstPost, $body): string {
            [, $level, $attributes, $headingText] = $heading;
            $label = trim(html_entity_decode(strip_tags($headingText), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($label === '') return $heading[0];

            if (preg_match('~\sid\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))~i', $attributes, $existingId, PREG_UNMATCHED_AS_NULL)) {
                $id = html_entity_decode($existingId[1] ?? $existingId[2] ?? $existingId[3], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if ($id === '') return $heading[0];
            } else {
                $id = 'default-'.$firstPost[1][0].'-heading-'.(count($postToc) + 1);
                while (str_contains($body, $id)) $id .= '-';
                $attributes .= ' id="'.e($id).'"';
            }
            $postToc[] = [$level, $id, $label];
            return '<h'.$level.$attributes.'>'.$headingText.'</h'.$level.'>';
        }, $content) ?? $content;
        $body = substr_replace($body, $content, $contentOffset, strlen($firstPost['content'][0]));
    }

}

if ($isTopicPage && stripos($body, '<img') !== false) {
    $body = cmx_content_image_dimensions($body);
}
?>
<!doctype html>
<html lang="<?= e($c['locale'] ?? 'zh-CN') ?>" class="default-stable-layout">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="icon" href="<?= e($assets.'index.svg') ?>" type="image/svg+xml">
  <?php if ($isFeedPage && $coverIndex > 0): ?>
    <link rel="preload" as="image" href="<?= e($assets.'default_cover.jpg') ?>">
  <?php endif; ?>
  <?php // Applies the stored/system colour scheme before the first paint; the deferred theme.js would otherwise let the light default flash. Inline is blocked by the CSP (script-src 'self'), and the versioned URL is immutable for a year. ?>
  <script src="/theme-assets/<?= rawurlencode(basename(__DIR__)) ?>/theme-boot.js?v=<?= e(asset_version(__DIR__.'/assets/theme-boot.js')) ?>"></script>
  <?= seo_head($title, $description, $indexable, $canonical, $c) ?>
  <?= !empty($indexable) ? seo_breadcrumb_jsonld($canonical, $title) : '' ?>
  <?= $theme_assets ?>
  <?= $cmxShopCss ?>
  <?= $plugin_stylesheets ?>
  <?= $theme_slots['head'] ?? '' ?>
</head>
<body id="top" class="default<?= $isHomePage ? ' is-home' : '' ?>">
  <a class="skip-link" href="#content-inner">跳到主要内容</a>
  <header id="page-header" class="<?= $hasPostHero ? 'post-bg' : 'nav-fixed' ?>">
    <nav id="nav" aria-label="主导航">
      <div id="blog-info"><a id="site-name" href="/"><?= e($site) ?></a></div>
      <div id="menus">
        <?php if ($hasPostHero): ?><a id="page-name" href="#top" hidden><?= $postTitle ?></a><?php endif; ?>
        <div class="menus_items">
        <a href="/"<?= $isHomeFeed ? ' aria-current="page"' : '' ?>>首页</a>
        <?php $navCatsInline = array_slice($categories, 0, 4); $navCatsRest = array_slice($categories, 4); ?>
        <?php foreach ($navCatsInline as $navCat): $navCatHref = $navCat[1]; ?>
          <a class="nav-category" href="<?= e($navCatHref) ?>"<?= $requestPath === $navCatHref ? ' aria-current="page"' : '' ?>><?= e(html_entity_decode($navCat[2], ENT_QUOTES, 'UTF-8')) ?></a>
        <?php endforeach; ?>
        <?php if ($navCatsRest): ?>
          <div class="menus_item"><a href="#forum-categories">更多</a>
            <div class="menus_item_child">
              <?php foreach ($navCatsRest as $navCat): ?><a href="<?= e($navCat[1]) ?>"><?= e(html_entity_decode($navCat[2], ENT_QUOTES, 'UTF-8')) ?></a><?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
        <?php $extensionNavigation = $theme_slots['navigation'] ?? ''; ?>
        <?php if ($extensionNavigation !== ''): ?><div id="extension-navigation"><?= $extensionNavigation ?></div><?php endif; ?>
      </div></div>
      <div id="nav-right">
        <a class="nav-button nav-icon" href="/search" aria-label="搜索" title="搜索"><span class="search-icon" aria-hidden="true"></span></a>
        <a class="nav-button nav-icon" href="<?= $user ? '/new' : '/login' ?>" aria-label="发帖" title="发帖"><span class="write-icon" aria-hidden="true">＋</span></a>
        <details id="toggle-menu" class="nav-button">
          <summary aria-label="菜单" title="菜单">☰<?php if ($unreadTotal > 0): ?><span class="nav-unread-badge"><?= $unreadTotal > 99 ? '99+' : $unreadTotal ?></span><?php endif; ?></summary>
          <div class="nav-popover">
            <a href="/">首页</a>
            <?php if ($user): ?>
              <a href="/me">个人中心</a><a href="/me?tab=orders">我的订单</a><a href="/me?tab=charge">余额充值</a>
              <a href="/me?tab=notifications">通知</a><a href="/messages">私信</a>
              <?php if (($user['role'] ?? '') === 'admin'): ?><a href="/admin">管理后台</a><?php endif; ?>
              <form method="post" action="/logout"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><button type="submit">退出登录</button></form>
            <?php else: ?>
              <a href="/login">登录</a><a href="/register">注册</a>
            <?php endif; ?>
          </div>
        </details>
      </div>
    </nav>
    <?php if ($hasPostHero): ?>
      <div id="post-hero"<?= $postTopicId !== '' ? ' data-topic-id="'.e($postTopicId).'"' : '' ?>>
        <div id="post-info">
          <h1 class="post-title"><?= $postTitle ?></h1>
          <div class="cmx-post-topline">
            <div id="post-firstinfo" class="topic-heading-topline"><?= $postState ?><?= $postCategory ?></div>
            <?php if ($postEdit !== '' || $postActions !== ''): ?>
              <div class="topic-actions" role="group" aria-label="主题操作"><?= $postEdit ?><?= $postActions ?></div>
            <?php endif; ?>
          </div>
          <?= $postTagsHtml ?>
          <div id="post-meta"><div class="meta-firstline"><?= $postAuthor ?><?= $postDates ?></div><div class="meta-secondline"><?= $postStats ?><?= $postUpdatedDates ?></div></div>
        </div>
        <div class="main-hero-waves-area waves-area" aria-hidden="true">
          <svg class="waves-svg" viewBox="0 24 150 28" preserveAspectRatio="none" shape-rendering="auto">
            <defs>
              <path id="gentle-wave" d="M -160 44 c 30 0 58 -18 88 -18 s 58 18 88 18 s 58 -18 88 -18 s 58 18 88 18 v 44 h -352 Z"/>
            </defs>
            <g class="parallax">
              <use href="#gentle-wave" x="48" y="0"/>
              <use href="#gentle-wave" x="48" y="4"/>
              <use href="#gentle-wave" x="48" y="8"/>
            </g>
          </svg>
        </div>
      </div>
    <?php endif; ?>
  </header>
  <?= $theme_slots['header_after'] ?? '' ?>

  <?php if ($cmxFlash !== ''): ?><div class="cmx-flash cmx-page-flash"><?= $cmxFlash ?></div><?php endif; ?>

  <?php if ($isHomeFeed && $isFeedPage): ?>
    <div id="home_top">
      <div class="cmx-marquee" aria-label="心之所向">
        <span class="cmx-marquee-sheen" aria-hidden="true"></span>
        <span class="cmx-orbit-mini" aria-hidden="true">
          <span class="cmx-orbit-mini-core">PRO</span>
          <span class="cmx-orbit-mini-ring"><i></i><i></i><i></i><i></i></span>
        </span>
        <div class="cmx-marquee-head">
          <span class="cmx-marquee-kicker"><i aria-hidden="true"></i>心之所向</span>
          <strong class="cmx-marquee-title">行稳致远</strong>
        </div>
        <ul class="cmx-service-list">
          <li class="is-web"><span class="cmx-service-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M2.8 18.6h18.4"/><path d="m4.2 18.6 5.2-9.3 3.6 6.2 2-3.3 4.8 6.4"/></svg></span><span class="cmx-service-name">山高水长</span></li>
          <li class="is-dev"><span class="cmx-service-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20.1 5.3 13.4a4.4 4.4 0 0 1 6.2-6.2l.5.5.5-.5a4.4 4.4 0 0 1 6.2 6.2L12 20.1Z"/></svg></span><span class="cmx-service-name">不负初心</span></li>
          <li class="is-ops"><span class="cmx-service-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M2.8 8h10.4a2.6 2.6 0 1 0-2.6-2.6"/><path d="M2.8 12.6h13.6a2.6 2.6 0 1 1-2.6 2.6"/><path d="M2.8 17.2h6.6"/></svg></span><span class="cmx-service-name">风起云涌</span></li>
          <li class="is-custom"><span class="cmx-service-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M20.3 14.7A8.5 8.5 0 0 1 9.1 3.5 8.5 8.5 0 1 0 20.3 14.7Z"/><path d="m17.8 3.2.62 1.62 1.62.62-1.62.62-.62 1.62-.62-1.62-1.62-.62 1.62-.62.62-1.62Z"/></svg></span><span class="cmx-service-name">唯愿心安</span></li>
        </ul>
      </div>
    </div>
  <?php endif; ?>

  <main id="content-inner" class="layout" tabindex="-1">
    <div class="default-main">
      <?= $theme_slots['content_before'] ?? '' ?>
      <?php if ($isFeedPage): ?><div id="recent-posts" class="recent-posts<?= $isHomeFeed ? ' is-home-feed' : '' ?>"><?php endif; ?>
      <?= $body ?>
      <?php if ($isFeedPage): ?></div><?php endif; ?>
      <?= $theme_slots['content_after'] ?? '' ?>
    </div>
    <aside id="aside-content" aria-label="社区侧栏">
      <section class="card-widget card-info">
        <div class="card-content">
          <a id="author-info__sayhi" class="author-info__sayhi" href="<?= $user ? '/me' : '/login' ?>"><?= $user ? '欢迎回来' : '你好，很高兴见到你' ?></a>
          <span class="author-info__mark" aria-hidden="true"><?= e(function_exists('mb_substr') ? mb_substr(trim((string)$site), 0, 1) : substr(trim((string)$site), 0, 1)) ?></span>
          <a class="author-info__identity" href="/"><span class="author-info__kicker">社区论坛</span><strong class="author-info__name"><?= e($site) ?></strong><span class="author-info__desc">分享经验，参与社区讨论。</span></a>
          <div class="card-info-social-icons">
            <a href="/search" aria-label="搜索" title="搜索"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.6-3.6"/></svg></a>
            <a href="<?= $user ? '/me' : '/register' ?>" aria-label="<?= $user ? '个人中心' : '注册' ?>" title="<?= $user ? '个人中心' : '注册' ?>"><?php if ($user): ?><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.6"/><path d="M5 20c.9-3.6 3.6-5.4 7-5.4s6.1 1.8 7 5.4"/></svg><?php else: ?><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg><?php endif; ?></a>
          </div>
        </div>
      </section>
      <a class="card-widget card-weixin" href="<?= $user ? '/new' : '/register' ?>">
        <span class="card-weixin-copy"><strong><?= $user ? '参与社区讨论' : '加入社区' ?></strong><span><?= e($site) ?></span></span>
        <span class="card-weixin-arrow" aria-hidden="true">→</span>
      </a>
      <?php if (($settings['announcement'] ?? '') !== ''): ?>
        <section class="card-widget card-announcement" id="forum-announcement"><h2 class="item-headline"><span class="announcement-icon" aria-hidden="true">◖</span>公告</h2><div><?= e($settings['announcement']) ?></div></section>
      <?php endif; ?>
      <div class="sticky_layout">
        <?php if ($postToc): ?>
          <section class="card-widget" id="card-toc">
            <h2 class="item-headline">目录</h2>
            <nav aria-label="帖子目录"><ol id="aside-topic-toc" class="toc-content">
              <?php foreach ($postToc as [$level, $headingId, $label]): ?>
                <li data-level="<?= e($level) ?>"><a href="#<?= e(rawurlencode($headingId)) ?>"><?= e($label) ?></a></li>
              <?php endforeach; ?>
            </ol></nav>
          </section>
        <?php endif; ?>
        <section class="card-widget card-tags" id="forum-categories">
          <nav class="card-tag-cloud" aria-label="讨论分区"><a href="/">全部讨论</a><?= $left ?></nav>
        </section>
        <?php
        $archiveMonths = [];
        if (function_exists('cached')) {
            try {
                $archiveLabels = ['', '一月', '二月', '三月', '四月', '五月', '六月', '七月', '八月', '九月', '十月', '十一月', '十二月'];
                // 归档是全表 GROUP BY（substr 无法走索引）。若挂到 topics 版本键，
                // 每发一帖都会让下一个页面重算全表；侧栏允许 5 分钟延迟，改用纯 TTL 键。
                // 过期后先返回旧值，由八分之一的请求在单飞锁内重建，避免整页卡在全表扫描上。
                $archiveRows = cached('maxpro:sidebar:archive:v2', 300, static fn(): array => [h('SELECT substr(created_at,1,7) AS ym, COUNT(*) AS total FROM topics WHERE status="normal" GROUP BY ym ORDER BY ym DESC LIMIT 8')->fetchAll()], 3600)[0] ?? [];
                foreach ($archiveRows as $archiveRow) {
                    $archiveYm = (string)($archiveRow['ym'] ?? '');
                    $archiveMonth = (int)substr($archiveYm, 5, 2);
                    if ($archiveMonth < 1 || $archiveMonth > 12) continue;
                    $archiveMonths[] = [$archiveLabels[$archiveMonth].' '.substr($archiveYm, 0, 4), (int)($archiveRow['total'] ?? 0)];
                }
            } catch (Throwable $error) {
                $archiveMonths = [];
            }
        }
        ?>
        <?php if ($archiveMonths): ?>
          <section class="card-widget card-archives" id="aside-archives" aria-labelledby="aside-archives-title">
            <h2 class="item-headline" id="aside-archives-title">文章归档</h2>
            <div class="archive-grid">
              <?php foreach ($archiveMonths as [$archiveLabel, $archiveTotal]): ?>
                <div class="archive-cell"><span class="archive-label"><?= e($archiveLabel) ?></span><strong class="archive-count"><?= (int)$archiveTotal ?> 篇</strong></div>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endif; ?>
        <?php
        $sidebarTags = [];
        if (function_exists('cmx_topic_tags_cloud')) {
            try {
                $sidebarTags = cmx_topic_tags_cloud(20);
            } catch (Throwable $error) {
                $sidebarTags = [];
            }
        }
        ?>
        <?php if ($sidebarTags): ?>
          <section class="card-widget card-keywords" id="aside-keywords" aria-labelledby="aside-keywords-title">
            <h2 class="item-headline" id="aside-keywords-title">热门标签</h2>
            <div class="tag-cloud">
              <?php foreach ($sidebarTags as $tag): ?>
                <span class="tag-chip" title="<?= (int)$tag['count'] ?> 个主题"><?= e($tag['label']) ?></span>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endif; ?>
        <?php if ($siteDays !== null): ?>
          <section class="card-widget card-webinfo" id="aside-site-info" aria-labelledby="aside-site-info-title">
            <h2 class="item-headline" id="aside-site-info-title">站点统计</h2>
            <dl class="webinfo">
              <div class="webinfo-item">
                <dt class="webinfo-item-title">建站天数</dt>
                <dd class="item-count"><?= e(number_format($siteDays).' 天') ?></dd>
              </div>
            </dl>
          </section>
        <?php endif; ?>
        <?= $theme_slots['sidebar'] ?? '' ?>
      </div>
    </aside>
  </main>

  <?= $theme_slots['footer_before'] ?? '' ?>
  <?= $theme_slots['footer'] ?? '' ?>
  <footer id="footer">
    <div id="footer-wrap">
      <div class="footer-bar">
        <a class="footer-brand-name" href="/"><?= e($site) ?></a>
        <div class="footer-meta">
          <span class="copyright">&copy;<?= date('Y') ?> <?= e($site) ?></span>
          <a class="footer-credit" href="https://bolgk.eu.org/">模板</a>
        </div>
      </div>
    </div>
  </footer>
  <div id="rightside"><button type="button" id="theme-mode" aria-label="切换深色模式" title="切换深色模式" hidden>◐</button><a href="#top" aria-label="返回顶部" title="返回顶部">↑</a></div>
  <?php $cmxDockIsMessages = preg_match('~^/messages\b~', $requestPath) === 1; ?>
  <?php $cmxDockIsMe = preg_match('~^/(?:me\b|u/)~', $requestPath) === 1; ?>
  <?php $cmxDockUnreadLabel = $unreadTotal > 99 ? '99+' : (string)$unreadTotal; ?>
  <nav id="cmx-mobile-dock" class="cmx-mobile-dock" aria-label="手机底部导航">
    <a class="cmx-dock-item" href="/"<?= $isHomeFeed ? ' aria-current="page"' : '' ?>>
      <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M11.3 3.2a1.1 1.1 0 0 1 1.4 0l7.9 6.9c.2.2.3.5.3.8v8.4c0 1.1-.9 2-2 2h-4.2v-5.2a2.9 2.9 0 0 0-5.8 0v5.2H5.1c-1.1 0-2-.9-2-2v-8.4c0-.3.1-.6.3-.8l7.9-6.9Z"/></svg>
      <span>首页</span>
    </a>
    <a class="cmx-dock-item" href="/" data-cmx-sheet-open aria-haspopup="dialog">
      <svg viewBox="0 0 24 24" aria-hidden="true" fill="currentColor"><rect x="3.6" y="3.6" width="7.4" height="7.4" rx="2.3"/><rect x="13" y="3.6" width="7.4" height="7.4" rx="2.3"/><rect x="3.6" y="13" width="7.4" height="7.4" rx="2.3"/><rect x="13" y="13" width="7.4" height="7.4" rx="2.3"/></svg>
      <span>分区</span>
    </a>
    <a class="cmx-dock-center" href="<?= $user ? '/new' : '/login' ?>" aria-label="发布" title="发布"<?= str_starts_with($requestPath, '/new') ? ' aria-current="page"' : '' ?>>
      <svg viewBox="0 0 24 24" aria-hidden="true" fill="currentColor"><path d="M2.6 20.4 21.5 12 2.6 3.6v6.6l13.2 1.8-13.2 1.8v6.6Z"/></svg>
    </a>
    <a class="cmx-dock-item" href="<?= $user ? '/messages' : '/login' ?>"<?= $cmxDockIsMessages ? ' aria-current="page"' : '' ?><?= $unreadTotal > 0 ? ' aria-label="消息，'.$cmxDockUnreadLabel.' 条未读"' : '' ?>>
      <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" fill-rule="evenodd" clip-rule="evenodd" d="M12 3.3c-5.1 0-9.2 3.5-9.2 7.9 0 2.3 1.2 4.5 3.2 5.9l-.7 3.3a.7.7 0 0 0 1 .8l3.9-2.1c.6.1 1.2.2 1.8.2 5.1 0 9.2-3.6 9.2-8S17.1 3.3 12 3.3Zm-3.2 8.9a1.2 1.2 0 1 1 0-2.4 1.2 1.2 0 0 1 0 2.4Zm6.4 0a1.2 1.2 0 1 1 0-2.4 1.2 1.2 0 0 1 0 2.4Z"/></svg>
      <span>消息</span>
      <?php if ($unreadTotal > 0): ?><span class="cmx-dock-badge" aria-hidden="true"><?= $cmxDockUnreadLabel ?></span><?php endif; ?>
    </a>
    <a class="cmx-dock-item" href="<?= $user ? '/me' : '/login' ?>"<?= $cmxDockIsMe ? ' aria-current="page"' : '' ?>>
      <svg viewBox="0 0 24 24" aria-hidden="true" fill="currentColor"><circle cx="12" cy="7.6" r="3.8"/><path d="M12 13.2c-4.1 0-7.2 2.2-7.8 5.6-.1.7.4 1.2 1.1 1.2h13.4c.7 0 1.2-.5 1.1-1.2-.6-3.4-3.7-5.6-7.8-5.6Z"/></svg>
      <span>我的</span>
    </a>
  </nav>
  <dialog class="cmx-category-sheet" id="cmx-category-sheet" aria-labelledby="cmx-category-sheet-title">
    <div class="cmx-sheet-head">
      <strong id="cmx-category-sheet-title">讨论分区</strong>
      <a href="/">全部</a>
      <button type="button" class="cmx-sheet-close" data-cmx-sheet-close>完成</button>
    </div>
    <nav class="cmx-sheet-list" aria-label="讨论分区">
      <?php if ($categories): ?><?php foreach ($categories as $category): ?><a href="<?= e($category[1]) ?>"<?= $requestPath === $category[1] ? ' aria-current="page"' : '' ?>><span class="cmx-sheet-cat"><?= e(html_entity_decode($category[2], ENT_QUOTES, 'UTF-8')) ?></span></a><?php endforeach; ?><?php else: ?><p class="cmx-sheet-empty">暂无分区</p><?php endif; ?>
    </nav>
  </dialog>
  <dialog class="cmx-pay-modal" id="cmx-pay-modal" aria-labelledby="cmx-pay-modal-title">
    <div class="cmx-pay-modal-head">
      <strong id="cmx-pay-modal-title">支付订单</strong>
      <button type="button" class="cmx-pay-modal-close" data-cmx-pay-close aria-label="关闭">×</button>
    </div>
    <div class="cmx-pay-modal-body" data-cmx-pay-body></div>
  </dialog>
  <?= $theme_slots['body_end'] ?? '' ?>
  <?= $plugin_javascripts ?>
</body>
</html>
