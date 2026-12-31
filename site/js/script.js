// Valais Traductions — trois petits comportements. Sans ce script, tout le
// contenu reste lisible ; seul le formulaire de contact en a besoin (la page
// donne alors l'adresse e-mail).

(function () {
  'use strict';

  // 1. La crête glisse lentement pendant le défilement, le calque du fond
  //    moins vite que celui de devant (voir .ridge dans style.css).
  var ridges = Array.prototype.slice.call(document.querySelectorAll('.ridge'));
  var still = window.matchMedia('(prefers-reduced-motion: reduce)');

  if (ridges.length && !still.matches) {
    var place = function () {
      var vh = window.innerHeight;
      ridges.forEach(function (ridge) {
        var box = ridge.getBoundingClientRect();
        if (box.bottom < -50 || box.top > vh + 50) return;
        // 0 quand la crête entre par le bas de l'écran, 1 quand elle sort par le haut
        var seen = (vh - box.top) / (vh + box.height);
        ridge.style.setProperty('--pan', (Math.max(0, Math.min(1, seen)) * 0.2 * window.innerWidth).toFixed(1) + 'px');
      });
    };
    // Le navigateur regroupe déjà les événements de défilement par image affichée.
    window.addEventListener('scroll', place, { passive: true });
    window.addEventListener('resize', place);
    place();
  }

  // 2. Bêtisier : une capture d'écran affichée plus petite que sa taille réelle
  //    s'ouvre en grand au clic, et une ligne sous l'image le dit. Les autres
  //    restent de simples images.
  var shots = document.querySelectorAll('.entry figure a');
  if (shots.length && typeof HTMLDialogElement === 'function') {
    var words = {
      fr: { close: 'Fermer', zoom: 'Agrandir l’image' },
      de: { close: 'Schliessen', zoom: 'Bild vergrössern' }
    }[document.documentElement.lang.slice(0, 2)] || { close: 'Close', zoom: 'Enlarge image' };
    var box = document.createElement('dialog');
    box.className = 'lightbox';
    var close = document.createElement('button');
    close.type = 'button';
    close.textContent = '×';
    close.autofocus = true;   // à l'ouverture, le clavier arrive sur ce bouton
    close.setAttribute('aria-label', words.close);
    var pane = document.createElement('div');
    pane.className = 'lightbox__scroll';
    var big = document.createElement('img');
    pane.appendChild(big);
    box.appendChild(pane);
    box.appendChild(close);
    document.body.appendChild(box);
    // Un clic sur le bouton, sur l'image ou à côté referme ; la touche Échap aussi.
    box.addEventListener('click', function (event) {
      if (event.target !== pane) box.close();
    });

    Array.prototype.forEach.call(shots, function (link) {
      var small = link.querySelector('img');
      var full = link.getAttribute('href');
      // Taille réelle : celle du fichier une fois chargé, sinon celle écrite dans la page
      // (une image pas encore chargée annonce une largeur de 0).
      var realWidth = function () { return small.naturalWidth || parseInt(small.getAttribute('width'), 10) || 0; };
      var realHeight = function () { return small.naturalHeight || parseInt(small.getAttribute('height'), 10) || 0; };
      var shrunk = function () { return realWidth() > small.clientWidth * 1.15; };
      // Affichée à sa taille réelle, l'image n'a rien à agrandir : sans adresse, ce n'est
      // plus un lien, ni à la souris ni au clavier.
      var mark = function () {
        var zoom = shrunk();
        link.classList.toggle('is-zoomable', zoom);
        if (zoom) {
          link.setAttribute('href', full);
          link.setAttribute('data-zoom', words.zoom);   // affiché par style.css sous l'image
        } else {
          link.removeAttribute('href');
          link.removeAttribute('data-zoom');
        }
      };
      mark();
      small.addEventListener('load', mark);
      // À chaque changement de taille de l'image affichée (fenêtre, rotation du téléphone)
      if (window.ResizeObserver) new ResizeObserver(mark).observe(small);
      else window.addEventListener('resize', mark);

      link.addEventListener('click', function (event) {
        if (!link.classList.contains('is-zoomable')) return;
        if (event.ctrlKey || event.metaKey || event.shiftKey) return;
        event.preventDefault();
        big.src = full;
        big.alt = small.alt;
        big.width = realWidth();
        big.height = realHeight();
        box.setAttribute('aria-label', small.alt);
        box.showModal();
        pane.scrollTo(0, 0);
      });
    });
  }

  // 3. Contact : envoi sans quitter la page, avec un message clair.
  //    contact.php n'accepte un message qu'accompagné d'un jeton qu'il a délivré lui-même
  //    quelques secondes plus tôt. La page le demande dès son ouverture ; un robot qui écrit
  //    directement à contact.php, sans ouvrir la page, n'en a pas.
  var form = document.querySelector('[data-contact-form]');
  if (form && window.fetch) {
    var status = form.querySelector('.status');
    var button = form.querySelector('button[type="submit"]');
    var say = function (state, text) { status.dataset.state = state; status.textContent = text; };
    var wait = function (ms) { return new Promise(function (go) { setTimeout(go, ms); }); };

    // Une demande qui reste sans réponse est abandonnée après un délai : le visiteur voit
    // alors le message d'erreur, avec l'adresse e-mail, plutôt qu'un envoi qui ne finit pas.
    var ask = function (url, options, seconds) {
      if (!window.AbortController) return fetch(url, options);
      var stop = new AbortController();
      var timer = setTimeout(function () { stop.abort(); }, seconds * 1000);
      options.signal = stop.signal;
      return fetch(url, options).then(
        function (answer) { clearTimeout(timer); return answer; },
        function (error) { clearTimeout(timer); throw error; }
      );
    };

    var token = '';
    var askToken = function () {
      return ask(form.action + '?jeton=1', { headers: { Accept: 'application/json' }, cache: 'no-store' }, 8)
        .then(function (answer) { return answer.json(); })
        .then(function (data) { token = data.jeton || ''; })
        .catch(function () { token = ''; });      // sans jeton, contact.php refuse et on réessaie plus bas
    };
    var ready = askToken();

    var send = function () {
      var fields = new FormData(form);
      fields.append('vt_token', token);
      return ask(form.action, { method: 'POST', body: fields, headers: { Accept: 'application/json' } }, 25)
        .then(function (answer) { return answer.json(); });
    };

    // La page est livrée avec le bouton inactif et une ligne qui donne l'adresse e-mail, pour
    // le visiteur chez qui ce script ne tourne pas. Ici, il tourne : on rend le formulaire.
    button.disabled = false;
    status.textContent = '';

    form.addEventListener('submit', function (event) {
      event.preventDefault();
      button.disabled = true;
      say('sending', form.dataset.sending);
      ready.then(send)
        .then(function (data) {
          // Jeton refusé : trop récent (formulaire envoyé en moins de trois secondes), périmé
          // (page restée ouverte des heures) ou jamais reçu. On en demande un autre, on attend
          // qu'il soit accepté et on renvoie le message, une seule fois.
          if (data.result !== 'token') return data;
          return askToken().then(function () { return wait(3500); }).then(send);
        })
        .then(function (data) {
          if (!data.ok) throw new Error('not sent');
          form.reset();
          say('ok', form.dataset.ok);
        })
        .catch(function () { say('error', form.dataset.error); })
        .then(function () { button.disabled = false; });
    });
  }
})();
