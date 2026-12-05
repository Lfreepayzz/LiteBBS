(() => {
  const root = document.documentElement;
  const storageKey = 'qx-theme';

  const toggle = document.querySelector('[data-qx-theme-toggle]');
  const syncToggle = () => {
    if (!toggle) return;
    const light = root.getAttribute('data-theme') === 'light';
    toggle.setAttribute('aria-label', light ? '切换到深色主题' : '切换到浅色主题');
    toggle.setAttribute('title', light ? '切换到深色主题' : '切换到浅色主题');
  };
  if (toggle) {
    toggle.addEventListener('click', () => {
      const next = root.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
      root.setAttribute('data-theme', next);
      try { localStorage.setItem(storageKey, next); } catch (error) { /* 忽略隐私模式存储异常 */ }
      syncToggle();
    });
    syncToggle();
  }

  // 核心登录表单默认把欢迎语放在 .error 中，这里只把它降级为中性提示。
  document.querySelectorAll('.qx-auth-card .error').forEach((node) => {
    if (node.textContent.trim() === '欢迎回来。') node.classList.add('qx-muted-note');
  });

  // 主题页浏览量统计，沿用核心接口。
  const topicMatch = location.pathname.match(/^\/(?:t\/(\d+)|topic-(\d+)(?:-\d+)?)$/);
  if (topicMatch) {
    const topicId = topicMatch[1] || topicMatch[2];
    const recordView = () => {
      fetch('/topic-views/' + topicId, { method: 'POST', credentials: 'same-origin' }).catch(() => {});
    };
    if (document.readyState === 'complete') {
      if ('requestIdleCallback' in window) window.requestIdleCallback(recordView, { timeout: 2000 });
      else window.setTimeout(recordView, 250);
    } else {
      window.addEventListener('load', () => {
        if ('requestIdleCallback' in window) window.requestIdleCallback(recordView, { timeout: 2000 });
        else window.setTimeout(recordView, 250);
      }, { once: true });
    }
  }

  // 回复指定楼层。
  const composer = document.querySelector('#reply-composer');
  const textarea = document.querySelector('#reply-body');
  if (composer && textarea) {
    const note = composer.querySelector('.reply-quote-note');
    const quoteInput = document.querySelector('#reply-to-post');
    document.querySelectorAll('.reply-floor').forEach((button) => {
      button.addEventListener('click', () => {
        const post = button.closest('.post');
        const floor = button.dataset.floor || '';
        if (quoteInput) quoteInput.value = post ? post.id.replace(/^p/, '') : '';
        if (note) {
          note.hidden = false;
          const label = note.querySelector('strong');
          const preview = note.querySelector('blockquote');
          if (label) label.textContent = '回复 ' + floor + ' 楼';
          if (preview) preview.textContent = (post && post.querySelector('.body') ? post.querySelector('.body').textContent : '').trim();
        }
        composer.scrollIntoView({ behavior: 'smooth', block: 'start' });
        textarea.focus({ preventScroll: true });
        textarea.setSelectionRange(textarea.value.length, textarea.value.length);
      });
    });
  }

  // 阅读进度条。
  const progress = document.querySelector('[data-qx-progress]');
  if (progress) {
    let frame = 0;
    const updateProgress = () => {
      frame = 0;
      const height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
      const ratio = height > 0 ? Math.min(1, Math.max(0, window.scrollY / height)) : 0;
      progress.style.transform = 'scaleX(' + ratio.toFixed(4) + ')';
    };
    window.addEventListener('scroll', () => {
      if (!frame) frame = window.requestAnimationFrame(updateProgress);
    }, { passive: true });
    updateProgress();
  }

  // 复制主题链接。
  document.querySelectorAll('[data-qx-copy]').forEach((button) => {
    button.addEventListener('click', async () => {
      const original = button.textContent;
      try {
        await navigator.clipboard.writeText(location.href);
        button.textContent = '已复制';
      } catch (error) {
        button.textContent = '复制失败';
      }
      window.setTimeout(() => { button.textContent = original; }, 1600);
    });
  });
})();
