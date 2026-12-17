const form = document.querySelector('[data-vedismm-tracking-form]');

if (form) {
  const shorten = form.querySelector('[data-vedismm-shorten-links]');
  const source = form.querySelector('[data-vedismm-add-source]');
  const button = form.querySelector('button[type=submit]');
  const result = form.querySelector('[role=status]');
  const link = form.querySelector('[data-draft-link]');

  const syncDependency = () => {
    if (!shorten.checked) {
      source.checked = false;
    }
    source.disabled = !shorten.checked;
  };

  shorten.addEventListener('change', syncDependency);
  syncDependency();
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (button.disabled) return;
    button.disabled = true;
    link.hidden = true;
    result.textContent = form.dataset.sending;
    try {
      const response = await fetch(form.action, {
        method: 'POST',
        credentials: 'same-origin',
        body: new FormData(form),
        headers: {Accept: 'application/json'}
      });
      const data = await response.json();
      if (response.ok && Number.isSafeInteger(data.post_id) && data.post_id > 0) {
        result.textContent = form.dataset.ready;
        link.href = 'https://vedismm.ru/app/posts/' + data.post_id + '/edit';
        link.hidden = false;
      } else {
        const key = ['token', 'scope', 'setup', 'content', 'page', 'denied'].includes(data.error)
          ? data.error : 'failed';
        result.textContent = form.dataset[key];
      }
    } catch {
      result.textContent = form.dataset.failed;
    } finally {
      button.disabled = false;
    }
  });
  button.disabled = false;
}
