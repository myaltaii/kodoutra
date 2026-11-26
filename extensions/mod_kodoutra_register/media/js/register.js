/**
 * Форма регистрации команды: добавление и удаление участников,
 * счётчик «N из максимума» и проверка повторяющихся имён.
 * Окончательная проверка всё равно делается на сервере.
 */
(() => {
  'use strict';

  document.querySelectorAll('form.ko-form[data-max]').forEach((form) => {
    const min = Math.max(1, parseInt(form.dataset.min, 10) || 1);
    const max = Math.max(min, parseInt(form.dataset.max, 10) || min);
    const list = form.querySelector('[data-members]');
    const template = form.querySelector('template[data-member-template]');
    const addButton = form.querySelector('[data-add]');
    const counter = form.querySelector('[data-count]');
    const formError = form.querySelector('[data-form-error]');
    const labelText = form.dataset.memberLabel || '%d';

    if (!list || !template || !addButton) {
      return;
    }

    form.classList.add('is-enhanced');

    // Пустые необязательные поля нужны только без JavaScript: убираем их
    list.querySelectorAll('[data-member][data-optional]').forEach((row) => {
      const input = row.querySelector('input');

      if (input && input.value.trim() === '') {
        row.remove();
      } else if (input) {
        input.required = true;
        row.removeAttribute('data-optional');
      }
    });

    const rows = () => Array.from(list.querySelectorAll('[data-member]'));
    const total = () => rows().length + 1; // +1 — капитан
    let nextId = 0;

    const refresh = () => {
      const count = total();

      if (counter) {
        counter.textContent = String(count);
      }

      addButton.disabled = count >= max;

      rows().forEach((row, index) => {
        const label = row.querySelector('label');
        const remove = row.querySelector('[data-remove]');

        if (label) {
          label.textContent = labelText.replace('%d', String(index + 2));
        }

        if (remove) {
          remove.disabled = count <= min;
        }
      });
    };

    addButton.addEventListener('click', () => {
      if (total() >= max) {
        return;
      }

      const row = template.content.firstElementChild.cloneNode(true);
      const input = row.querySelector('input');
      const label = row.querySelector('label');
      const id = `ko-member-new-${nextId += 1}`;

      input.id = id;
      label.htmlFor = id;
      list.appendChild(row);
      refresh();
      input.focus();
    });

    list.addEventListener('click', (event) => {
      const remove = event.target.closest('[data-remove]');

      if (!remove || total() <= min) {
        return;
      }

      remove.closest('[data-member]').remove();
      refresh();
      addButton.focus();
    });

    form.addEventListener('submit', (event) => {
      const names = [form.querySelector('[name="captain_name"]'), ...list.querySelectorAll('input')]
        .filter(Boolean)
        .map((input) => input.value.trim().toLowerCase())
        .filter((name) => name !== '');

      if (new Set(names).size !== names.length) {
        event.preventDefault();

        if (formError) {
          formError.textContent = form.dataset.duplicateError || '';
          formError.hidden = false;
          formError.scrollIntoView({ block: 'center', behavior: 'smooth' });
        }

        return;
      }

      if (formError) {
        formError.hidden = true;
      }
    });

    refresh();
  });
})();
