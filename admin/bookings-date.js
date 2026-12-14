(() => {
  'use strict';
  const dialog = document.getElementById('dateDialog');
  if (!dialog) return;
  const $ = (id) => document.getElementById(id);
  const hallName = (hall) => (hall === 'small' ? 'Small Hall' : 'Big Hall');
  const sessionName = (session) => ({ morning: ' (Morning)', evening: ' (Evening)' }[session] || '');
  const dateLabel = (ymd) => new Date(`${ymd}T00:00:00`).toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });

  document.querySelectorAll('[data-date-id]').forEach((button) => button.addEventListener('click', () => {
    const { dateId, dateRef, dateName, dateHall, dateSession, dateValue } = button.dataset;
    $('dateDialogId').value = dateId;
    $('dateDialogRef').textContent = dateRef;
    $('dateDialogGuest').textContent = dateName;
    $('dateDialogCurrent').textContent = `${hallName(dateHall)}${sessionName(dateSession)}, ${dateLabel(dateValue)}`;
    $('dateDialogHall').value = dateHall === 'small' ? 'small' : 'big';
    $('dateDialogSession').value = dateSession || 'full';
    window.syncHallSession?.($('dateDialogHall').form);
    $('dateDialogDate').value = '';
    dialog.showModal();
    $('dateDialogDate').focus();
  }));
  dialog.querySelectorAll('[data-date-close]').forEach((button) => button.addEventListener('click', () => dialog.close()));
  dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
})();
