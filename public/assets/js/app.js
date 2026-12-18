/* GlamifyMe front-end behaviour. No inline scripts are used (strict Content-Security-Policy). */
(function () {
  'use strict';

  // Mobile navigation toggle
  var toggle = document.querySelector('.nav-toggle');
  var nav = document.getElementById('nav');
  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      var open = nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', String(open));
    });
  }

  // Confirmation prompt for forms marked with data-confirm
  document.addEventListener('submit', function (ev) {
    var msg = ev.target.getAttribute && ev.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) { ev.preventDefault(); }
  });

  // Live salon search (progressive enhancement over the normal GET form)
  var search = document.getElementById('salon-search');
  var results = document.getElementById('salon-results');
  if (search && results && window.fetch) {
    var base = search.getAttribute('data-base') || '';
    var empty = document.getElementById('no-results');
    var timer = null;
    var render = function (salons) {
      results.textContent = '';
      salons.forEach(function (s) {
        var card = document.createElement('article'); card.className = 'card';
        var img = document.createElement('img');
        img.src = base + '/assets/images/salons/' + encodeURIComponent(s.image); img.alt = ''; img.width = 400; img.height = 240;
        var body = document.createElement('div'); body.className = 'card-body';
        var h = document.createElement('h3'); h.textContent = s.name;
        var p = document.createElement('p'); p.className = 'muted';
        var strong = document.createElement('strong'); strong.textContent = 'Area: ';
        p.appendChild(strong); p.appendChild(document.createTextNode(s.location));
        var actions = document.createElement('div'); actions.className = 'actions';
        var book = document.createElement('a'); book.className = 'btn btn-primary'; book.textContent = 'Book now';
        book.href = base + '/book.php?salon_id=' + encodeURIComponent(s.id);
        var more = document.createElement('a'); more.className = 'btn btn-dark'; more.textContent = 'Details';
        more.href = base + '/salon.php?id=' + encodeURIComponent(s.id);
        actions.appendChild(book); actions.appendChild(more);
        body.appendChild(h); body.appendChild(p); body.appendChild(actions);
        card.appendChild(img); card.appendChild(body); results.appendChild(card);
      });
      if (empty) { empty.hidden = salons.length > 0; }
    };
    search.addEventListener('input', function () {
      clearTimeout(timer);
      timer = setTimeout(function () {
        fetch(search.getAttribute('data-api') + '?q=' + encodeURIComponent(search.value.trim()))
          .then(function (r) { return r.json(); })
          .then(function (data) { render(data.salons || []); })
          .catch(function () { /* keep the server-rendered list if the request fails */ });
      }, 250);
    });
  }

  // Booking form: only offer time slots that are still free
  var form = document.getElementById('book-form');
  if (form && window.fetch) {
    var salon = document.getElementById('salon_id');
    var date = document.getElementById('date');
    var time = document.getElementById('time');
    var hint = document.getElementById('slot-hint');
    var refresh = function () {
      if (!salon.value || !date.value) { return; }
      var url = form.getAttribute('data-api') + '?salon_id=' + encodeURIComponent(salon.value) + '&date=' + encodeURIComponent(date.value);
      fetch(url).then(function (r) { return r.json(); }).then(function (data) {
        if (!data.available) { hint.textContent = data.error || 'Could not load availability.'; return; }
        Array.prototype.forEach.call(time.options, function (opt) {
          if (opt.value === '') { return; }
          var free = data.available.indexOf(opt.value) !== -1;
          opt.disabled = !free;
          if (!free && opt.selected) { time.value = ''; }
        });
        hint.textContent = data.available.length
          ? data.available.length + ' slot(s) available on this day.'
          : 'No free slots on this day. Please pick another date.';
      }).catch(function () { hint.textContent = 'Could not load availability.'; });
    };
    salon.addEventListener('change', refresh);
    date.addEventListener('change', refresh);
    refresh();
  }
})();
