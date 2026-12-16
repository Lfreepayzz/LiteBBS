const heading = document.querySelector('.topic-page-heading');
if (heading) navigator.sendBeacon('/topic-views/' + heading.dataset.topicId);
const editor = document.querySelector('#reply-body');
const quote = document.querySelector('.reply-quote-note');
for (const button of document.querySelectorAll('.reply-floor')) {
  if (!editor) {
    button.hidden = true;
    continue;
  }
  button.addEventListener('click', () => {
    if (!quote) return document.querySelector('.reply-guest-cta a')?.focus();
    const post = button.closest('.post');
    const target = document.querySelector('#reply-to-post');
    target.value = post.id.slice(1);
    quote.hidden = false;
    quote.querySelector('strong').textContent = `回复 ${button.dataset.floor} 楼`;
    quote.querySelector('blockquote').textContent = post.querySelector('.body').textContent.trim().slice(0, 120);
    let cancel = quote.querySelector('button');
    if (!cancel) {
      cancel = document.createElement('button');
      cancel.type = 'button';
      cancel.textContent = '取消引用';
      cancel.onclick = () => { target.value = ''; quote.hidden = true; editor.focus(); };
      quote.append(cancel);
    }
    editor.focus();
  });
}
