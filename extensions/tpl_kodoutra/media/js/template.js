/**
 * Мобильное меню: открыть/закрыть по кнопке, закрыть после перехода по ссылке.
 */
(() => {
  'use strict';

  const burger = document.querySelector('.ko-burger');
  const nav = document.getElementById('ko-nav');

  if (!burger || !nav) {
    return;
  }

  const setOpen = (open) => {
    burger.setAttribute('aria-expanded', String(open));
    nav.classList.toggle('is-open', open);
  };

  burger.addEventListener('click', () => {
    setOpen(burger.getAttribute('aria-expanded') !== 'true');
  });

  nav.addEventListener('click', (event) => {
    if (event.target.closest('a')) {
      setOpen(false);
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && nav.classList.contains('is-open')) {
      setOpen(false);
      burger.focus();
    }
  });
})();
