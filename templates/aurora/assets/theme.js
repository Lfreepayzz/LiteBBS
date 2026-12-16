(() => {
  const now = Date.now();
  document.querySelectorAll('.topic-feed-meta time, .topic-page-meta time, .reply-author-meta time').forEach((time) => {
    // Timestamps are rendered server-side with their final label and the
    // aurora-time-ready class; only format ones that still need it (fallback).
    if (time.classList.contains('aurora-time-ready')) return;
    const source = time.getAttribute('datetime') || time.textContent.trim();
    // Topic timestamps are stored in UTC; a timezone-less Date string is local time.
    const normalized = source.replace('发布于 ', '').replace('最近更新 ', '').replace(' ', 'T').replace(/(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})?$/, '');
    const date = new Date(`${normalized}${normalized.length === 16 ? ':00' : ''}Z`);
    const elapsed = now - date.getTime();
    if (Number.isNaN(elapsed)) {
      time.classList.add('aurora-time-ready');
      return;
    }

    const minutes = Math.max(0, Math.floor(elapsed / 60000));
    const label = minutes < 1 ? '刚刚' : minutes < 60 ? `${minutes} 分钟前` : minutes < 1440 ? `${Math.floor(minutes / 60)} 小时前` : `${Math.floor(minutes / 1440)} 天前`;
    const prefix = time.closest('.topic-page-meta') && source.startsWith('最近更新') ? '最近更新 ' : '';
    time.title = source;
    time.dateTime = source.replace('发布于 ', '').replace('最近更新 ', '').replace(' ', 'T');
    time.textContent = `${prefix}${label}`;
    time.classList.add('aurora-time-ready');
  });

  document.querySelectorAll('.post .body a[href]').forEach((link) => {
    if (link.origin === window.location.origin) return;
    link.target = '_blank';
    link.rel = 'noopener noreferrer';
  });

  const avatarColors = [
    ['#c8e1e5', '#285d6a', '#58b7c3'],
    ['#d8d4ed', '#51497b', '#9287ce'],
    ['#c9e5da', '#2e6758', '#55b996'],
    ['#e7d3e1', '#754464', '#bf89ae'],
    ['#cedfec', '#3b5d7b', '#729fca'],
    ['#d4e1cd', '#4e6844', '#91b879'],
  ];
  document.querySelectorAll('.topic-avatar,.topic-owner-avatar,.reply-avatar').forEach((avatar) => {
    const topic = avatar.closest('.topic-feed-item');
    const post = avatar.closest('.post');
    const owner = avatar.closest('.topic-page-meta');
    const author = topic ? topic.querySelector('.topic-author') : post ? post.querySelector('.reply-author-meta a') : owner ? owner.querySelector('a') : null;
    const name = author ? author.textContent.trim() : avatar.textContent.trim();
    if (!name) return;

    let hash = 0;
    for (let index = 0; index < name.length; index += 1) hash = (hash * 31 + name.charCodeAt(index)) >>> 0;
    const [background, foreground, border] = avatarColors[hash % avatarColors.length];
    avatar.style.backgroundColor = background;
    avatar.style.borderColor = border;
    avatar.style.color = foreground;
  });

  document.querySelectorAll('.post-reply .body > .markdown-body > blockquote').forEach((quote) => {
    const attribution = quote.previousElementSibling;
    let sourceAttribution = '';
    if (attribution && attribution.matches('p') && /^回复\s+[^：:]+[：:]$/.test(attribution.textContent.trim())) {
      sourceAttribution = attribution.textContent.trim();
      attribution.remove();
    }

    let source = quote;
    let nested = source.querySelector(':scope > blockquote');
    while (nested) {
      const nestedAttribution = nested.previousElementSibling;
      if (nestedAttribution && /^回复\s+[^：:]+[：:]$/.test(nestedAttribution.textContent.trim())) {
        sourceAttribution = nestedAttribution.textContent.trim();
      }
      source = nested;
      nested = source.querySelector(':scope > blockquote');
    }

    const preview = Array.from(source.children).find((element) => element.textContent.trim() !== '');
    if (!preview) return;
    if (sourceAttribution !== '') {
      quote.dataset.replyTo = sourceAttribution;
    }
    quote.replaceChildren(preview.cloneNode(true));
    quote.classList.add('aurora-quote-preview');
  });

  document.querySelectorAll('.post-delete').forEach((form) => {
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (!window.confirm('确认删除这条回复？')) return;
      const button = form.querySelector('button[type="submit"]');
      if (!button || button.disabled) return;

      button.disabled = true;
      const label = button.textContent;
      button.textContent = '删除中...';
      try {
        const response = await fetch(form.action, {
          method: 'POST',
          body: new FormData(form),
          credentials: 'same-origin',
        });
        if (!response.ok) throw new Error('删除失败');

        const post = form.closest('.post');
        if (post) post.remove();
        document.querySelectorAll('.replies-heading span, .topic-meta-count').forEach((count) => {
          const value = Number.parseInt(count.textContent, 10);
          if (Number.isFinite(value) && value > 0) count.textContent = count.classList.contains('topic-meta-count') ? `${value - 1} 条回复` : String(value - 1);
        });
      } catch (error) {
        button.disabled = false;
        button.textContent = label;
        alert('删除失败，请刷新页面后重试。');
      }
    });
  });

  document.querySelectorAll('.member-clear-notifications').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!window.confirm('确认清空全部通知？')) event.preventDefault();
    });
  });

})();
