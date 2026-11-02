document.querySelectorAll('[data-password-toggle]').forEach(button => {
 button.addEventListener('click', () => {
  const field = document.getElementById(button.dataset.passwordToggle);
  if (!field) return;
  const showing = field.type === 'password';
  field.type = showing ? 'text' : 'password';
  button.textContent = showing ? 'Ocultar' : 'Mostrar';
  button.setAttribute('aria-pressed', String(showing));
  button.setAttribute('aria-label', `${showing ? 'Ocultar' : 'Mostrar'} contraseña`);
 });
});
