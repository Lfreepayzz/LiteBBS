(() => {
  // 正文图片灯箱：点击正文图片放大查看，Esc 或点击空白处关闭。
  const images = document.querySelectorAll('.post .body img');
  if (images.length) {
    let overlay = null;
    let preview = null;
    let caption = null;
    let trigger = null;

    const close = () => {
      if (!overlay || !overlay.classList.contains('is-open')) return;
      overlay.classList.remove('is-open');
      document.body.classList.remove('aurora-viewer-open');
      const restore = trigger;
      trigger = null;
      restore?.focus({ preventScroll: true });
    };

    const build = () => {
      overlay = document.createElement('div');
      overlay.className = 'aurora-image-viewer';
      overlay.setAttribute('role', 'dialog');
      overlay.setAttribute('aria-modal', 'true');
      overlay.setAttribute('aria-label', '图片预览');
      overlay.innerHTML = '<button class="aurora-image-viewer-close" type="button" aria-label="关闭图片预览"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button><figure><img alt=""><figcaption></figcaption></figure>';
      preview = overlay.querySelector('img');
      caption = overlay.querySelector('figcaption');
      overlay.addEventListener('click', (event) => {
        if (event.target === overlay || event.target.closest('.aurora-image-viewer-close')) close();
      });
      document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') close();
      });
      document.body.appendChild(overlay);
    };

    const open = (image) => {
      if (!overlay) build();
      preview.src = image.currentSrc || image.src;
      preview.alt = image.alt || '';
      caption.textContent = image.alt || '';
      caption.hidden = !image.alt;
      trigger = image;
      overlay.classList.add('is-open');
      document.body.classList.add('aurora-viewer-open');
      overlay.querySelector('.aurora-image-viewer-close').focus({ preventScroll: true });
    };

    images.forEach((image) => {
      image.classList.add('aurora-zoomable');
      image.setAttribute('tabindex', '0');
      image.addEventListener('click', (event) => {
        // 图片被链接包裹时阻止跳转，直接进入预览。
        event.preventDefault();
        open(image);
      });
      image.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter' && event.key !== ' ') return;
        event.preventDefault();
        open(image);
      });
    });
  }

  const topicId = document.querySelector('.topic-page-heading[data-topic-id]')?.dataset.topicId;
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

  const composer = document.querySelector('#reply-composer');
  const textarea = document.querySelector('#reply-body');
  const replyTo = document.querySelector('#reply-to-post');
  if (!composer || !textarea || !replyTo) {
    if (document.body.dataset.auroraSignedIn === 'true' || document.querySelector('.locked-note')) return;

    const pagination = document.querySelector('.pagination');
    const loginReply = document.createElement('section');
    loginReply.className = 'reply-composer aurora-login-reply';
    loginReply.innerHTML = '<div class="reply-composer-heading"><div><p class="eyebrow">YOUR REPLY</p><h2>参与讨论</h2></div><span>登录后即可回复</span></div><div class="aurora-login-reply-editor"><a class="primary" href="/login">登录回复</a></div><div class="reply-composer-actions"><small>登录后可发布回复并参与讨论</small></div>';
    (pagination || document.querySelector('.topic-thread'))?.insertAdjacentElement('afterend', loginReply);
    return;
  }

  const note = composer.querySelector('.reply-quote-note');
  document.querySelectorAll('.reply-floor').forEach((button) => {
    button.addEventListener('click', () => {
      const post = button.closest('.post');
      const postId = post?.id.replace(/^p/, '') || '';
      if (!postId) return;

      replyTo.value = postId;
      if (note) {
        note.hidden = false;
        note.querySelector('strong').textContent = `回复 ${button.dataset.floor || ''} 楼`;
        note.querySelector('blockquote').textContent = post.querySelector('.body')?.textContent?.trim() || '';
      }

      composer.scrollIntoView({ behavior: 'smooth', block: 'start' });
      textarea.focus({ preventScroll: true });
      textarea.setSelectionRange(textarea.value.length, textarea.value.length);
    });
  });
})();
