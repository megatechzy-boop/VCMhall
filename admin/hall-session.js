// Shows the Morning / Evening choice only when the Small Hall is selected. The Big Hall is always booked for the full day.
(() => {
  'use strict';
  const sync = (form) => {
    const hall = form?.querySelector('select[name="hall"]');
    const session = form?.querySelector('select[name="session"]');
    if (!hall || !session) return;
    const small = hall.value === 'small';
    session.closest('label').hidden = !small;
    if (!small) session.value = 'full';
  };
  window.syncHallSession = sync;
  document.addEventListener('change', (event) => { if (event.target.matches?.('select[name="hall"]')) sync(event.target.form); });
  document.querySelectorAll('form').forEach(sync);
})();
