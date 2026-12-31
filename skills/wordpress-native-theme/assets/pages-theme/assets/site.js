document.documentElement.classList.add('js');

const button = document.querySelector('.menu-button');
const menu = document.querySelector('.site-menu');
if (button && menu) {
  const open = (on) => {
    menu.classList.toggle('is-open', on);
    button.setAttribute('aria-expanded', String(on));
  };
  button.addEventListener('click', () => open(!menu.classList.contains('is-open')));
  menu.addEventListener('click', (e) => e.target.closest('a') && open(false));
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && menu.classList.contains('is-open')) {
      open(false);
      button.focus();
    }
  });
}

document.querySelectorAll('form[data-send]').forEach((form) => {
  const message = form.querySelector('.form-message');
  const say = (name) => { message.textContent = form.querySelector('[data-message=' + name + ']').textContent; };
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const send = form.querySelector('[type=submit]');
    const data = Object.fromEntries(new FormData(form));
    data.form = form.dataset.form;
    data.lang = document.documentElement.lang;
    data.consent = form.elements.consent.checked ? 1 : 0;
    const request = { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data), credentials: 'omit', keepalive: true };
    send.disabled = true;
    message.textContent = '';
    try {
      const r = await fetch(form.dataset.send, request);
      if (!r.ok) throw r;
      say('ok');
      form.reset();
    } catch {
      say('fail');
    }
    send.disabled = false;
  });
});
