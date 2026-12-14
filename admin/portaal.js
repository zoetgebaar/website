// Team portal: asks for confirmation before a moment is deleted.
document.addEventListener('submit', event => {
  const form = event.target.closest('[data-bevestig]');
  if (form && !window.confirm(form.dataset.bevestig)) event.preventDefault();
});
