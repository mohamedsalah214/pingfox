// Sends the waitlist form without leaving the page. Without JavaScript the
// form still posts to waitlist.php, which redirects back with ?joined=1.
(function () {
  var form = document.getElementById('wl-form');
  var msg = document.getElementById('wl-msg');
  if (!form || !msg) return;

  function show(text, ok) {
    msg.textContent = text;
    msg.className = 'wl-msg ' + (ok ? 'ok' : 'err');
  }

  if (/[?&]joined=1/.test(location.search)) {
    show('You’re on the list. We’ll be in touch.', true);
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var button = form.querySelector('button');
    button.disabled = true;
    show('', true);

    fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      headers: { 'Accept': 'application/json' }
    })
      .then(function (res) { return res.json().catch(function () { return { ok: false }; }); })
      .then(function (data) {
        if (data.ok) {
          form.reset();
          form.hidden = true;
          show('You’re on the list. We’ll be in touch.', true);
        } else {
          show(data.message || 'Something went wrong. Please try again.', false);
        }
      })
      .catch(function () { show('Could not reach the server. Please try again.', false); })
      .finally(function () { button.disabled = false; });
  });
})();
