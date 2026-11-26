/**
 * Обратный отсчёт до старта хакатона.
 * Дата приходит с сервера в атрибуте data-start (UTC), поэтому часовой пояс
 * посетителя не важен: браузер сам переведёт её в местное время.
 */
(() => {
  'use strict';

  const pad = (value) => String(value).padStart(2, '0');

  document.querySelectorAll('.ko-timer[data-start]').forEach((timer) => {
    const start = Date.parse(timer.dataset.start);

    if (Number.isNaN(start)) {
      return;
    }

    const cells = {};
    timer.querySelectorAll('[data-unit]').forEach((cell) => {
      cells[cell.dataset.unit] = cell;
    });

    const label = timer.querySelector('[data-label]');
    let intervalId = null;

    const tick = () => {
      let left = Math.max(0, Math.floor((start - Date.now()) / 1000));

      if (left === 0) {
        timer.classList.add('is-done');

        if (label && timer.dataset.doneText) {
          label.textContent = timer.dataset.doneText;
        }

        if (intervalId !== null) {
          clearInterval(intervalId);
        }
      }

      const days = Math.floor(left / 86400);
      left %= 86400;
      const hours = Math.floor(left / 3600);
      left %= 3600;
      const minutes = Math.floor(left / 60);
      const seconds = left % 60;

      if (cells.days) cells.days.textContent = String(days);
      if (cells.hours) cells.hours.textContent = pad(hours);
      if (cells.minutes) cells.minutes.textContent = pad(minutes);
      if (cells.seconds) cells.seconds.textContent = pad(seconds);
    };

    tick();

    if (!timer.classList.contains('is-done')) {
      intervalId = setInterval(tick, 1000);
    }
  });
})();
