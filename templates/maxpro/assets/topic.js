(() => {
  // Open external links in post bodies in a new tab; in-site links and
  // same-page anchors stay in the current tab.
  document.querySelectorAll('.post .body a[href]').forEach((a) => {
    let url;
    try { url = new URL(a.getAttribute('href'), location.href); } catch { return; }
    if ((url.protocol === 'http:' || url.protocol === 'https:') && url.origin !== location.origin) {
      a.target = '_blank';
      a.rel = 'noopener noreferrer';
    }
  });

  const topicId = document.querySelector('.topic-page-heading[data-topic-id], #post-hero[data-topic-id]')?.dataset.topicId;
  if (/^[1-9][0-9]*$/.test(topicId || '')) {
    const recordView = () => fetch(`/topic-views/${topicId}`, {
      method: 'POST',
      credentials: 'same-origin',
    }).catch(() => {});
    const scheduleView = () => 'requestIdleCallback' in window
      ? window.requestIdleCallback(recordView, { timeout: 2000 })
      : window.setTimeout(recordView, 250);
    if (document.readyState === 'complete') scheduleView();
    else window.addEventListener('load', scheduleView, { once: true });
  }

  const pageHeader = document.getElementById('page-header');
  const pageName = document.getElementById('page-name');
  if (pageHeader && pageName) {
    const syncNavigation = () => {
      const scrolled = window.scrollY > pageHeader.offsetHeight - 60;
      pageHeader.classList.toggle('nav-fixed', scrolled);
      pageName.hidden = !scrolled;
    };
    syncNavigation();
    window.addEventListener('scroll', syncNavigation, { passive: true });
    window.addEventListener('resize', syncNavigation);
  }

  const composer = document.getElementById('reply-composer');
  const textarea = document.getElementById('reply-body');
  const replyTo = document.getElementById('reply-to-post');
  const thread = document.querySelector('.topic-thread');
  if (!thread || !composer || !textarea || !replyTo) return;

  const note = composer.querySelector('.reply-quote-note');
  thread.addEventListener('click', (event) => {
    const button = event.target.closest('.reply-floor');
    const post = button?.closest('article.post[id]');
    if (!post || !/^p\d+$/.test(post.id)) return;

    replyTo.value = post.id.slice(1);
    if (note) {
      note.querySelector('strong').textContent = `回复 ${button.dataset.floor} 楼`;
      note.querySelector('blockquote').textContent = post.querySelector('.body')?.innerText.trim() || '';
      note.hidden = false;
    }
    composer.scrollIntoView({ block: 'start' });
    textarea.focus({ preventScroll: true });
  });
})();

(() => {
  // Copy buttons in the resource download card (extraction password).
  document.addEventListener('click', (event) => {
    const btn = event.target.closest('[data-cmx-copy]');
    if (!btn) return;
    const text = btn.getAttribute('data-cmx-copy') || '';
    const done = () => {
      const label = btn.textContent;
      btn.classList.add('is-done');
      btn.textContent = '已复制';
      window.setTimeout(() => {
        btn.classList.remove('is-done');
        btn.textContent = label;
      }, 1600);
    };
    const fallback = () => {
      const area = document.createElement('textarea');
      area.value = text;
      area.setAttribute('readonly', '');
      area.style.cssText = 'position:fixed;top:0;left:0;opacity:0';
      document.body.appendChild(area);
      area.select();
      const ok = document.execCommand('copy');
      area.remove();
      if (ok) done();
    };
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text).then(done, fallback);
    } else {
      fallback();
    }
  });
})();
