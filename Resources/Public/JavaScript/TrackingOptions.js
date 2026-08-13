const form = document.querySelector('[data-vedismm-tracking-form]');

if (form) {
  const shorten = form.querySelector('[data-vedismm-shorten-links]');
  const source = form.querySelector('[data-vedismm-add-source]');

  const syncDependency = () => {
    if (!shorten.checked) {
      source.checked = false;
    }
    source.disabled = !shorten.checked;
  };

  shorten.addEventListener('change', syncDependency);
  syncDependency();
}
