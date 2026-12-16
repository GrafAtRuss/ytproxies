document.addEventListener('click', (event) => {
  const button = event.target.closest('[data-ytp-copy]');

  if (!button) {
    return;
  }

  const node = document.querySelector(button.getAttribute('data-ytp-copy'));

  if (!node) {
    return;
  }

  const text = node.textContent.trim();
  const done = button.getAttribute('data-ytp-done') || 'OK';
  const previous = button.textContent;

  const restore = () => {
    button.textContent = previous;
  };

  const copied = () => {
    button.textContent = done;
    window.setTimeout(restore, 1600);
  };

  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(text).then(copied).catch(() => {
      window.prompt('', text);
    });
    return;
  }

  window.prompt('', text);
});
