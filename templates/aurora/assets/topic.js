(() => {
  const topic = window.location.pathname.match(/^\/(?:t\/(\d+)|topic-(\d+)(?:-\d+)?)$/);
  if (topic) {
    const recordView = () => fetch(`/topic-views/${topic[1] || topic[2]}`, {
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
