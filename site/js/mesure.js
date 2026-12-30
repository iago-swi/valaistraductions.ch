// Valais Traductions — mesure d'audience avec Google Analytics, seulement si le visiteur
// l'accepte. Sans accord, rien n'est chargé depuis Google et aucun cookie n'est déposé.
// Sans ce script, le site fonctionne de la même façon, sans mesure.

(function () {
  'use strict';

  // Identifiant de mesure de la propriété Google Analytics 4, de la forme « G-XXXXXXXXXX ».
  // S'il est vide : pas de mesure, pas de bandeau, pas de lien « Cookies ». Les mentions
  // légales décrivent la mesure : ne pas mettre en ligne avec un identifiant vide.
  var ID = 'G-TC4HM5GTMK';
  if (!/^G-[A-Z0-9]{4,}$/.test(ID)) return;

  var KEY = 'vt-mesure';                        // où le choix est gardé, dans le navigateur du visiteur
  var SIX_MONTHS = 183 * 24 * 3600 * 1000;      // passé ce délai, la question est reposée
  var THIRTEEN_MONTHS = 395 * 24 * 3600;        // durée des cookies de Google Analytics, en secondes

  var words = {
    fr: {
      label: 'Mesure d’audience',
      text: 'Ce site mesure sa fréquentation avec Google Analytics, si vous l’acceptez.',
      more: 'En savoir plus', page: 'mentions-legales.html#mesure',
      yes: 'Accepter', no: 'Refuser', cookies: 'Cookies',
      yesNow: 'Choix actuel\u202F: accepté.', noNow: 'Choix actuel\u202F: refusé.'
    },
    de: {
      label: 'Reichweitenmessung',
      text: 'Diese Website misst ihre Besucherzahlen mit Google Analytics, wenn Sie zustimmen.',
      more: 'Mehr erfahren', page: 'impressum.html#messung',
      yes: 'Zustimmen', no: 'Ablehnen', cookies: 'Cookies',
      yesNow: 'Aktuelle Wahl: zugestimmt.', noNow: 'Aktuelle Wahl: abgelehnt.'
    }
  }[document.documentElement.lang.slice(0, 2)] || {
    label: 'Audience measurement',
    text: 'This site measures its traffic with Google Analytics, if you agree.',
    more: 'Learn more', page: 'legal-notice.html#measurement',
    yes: 'Accept', no: 'Decline', cookies: 'Cookies',
    yesNow: 'Current choice: accepted.', noNow: 'Current choice: declined.'
  };

  // 1. Le choix du visiteur : « yes » ou « no », avec sa date. Si le navigateur refuse de
  //    l'enregistrer (navigation privée stricte), il ne vaut que pour la page affichée.
  //    Un navigateur qui demande de ne pas être pisté (« Global Privacy Control », « Do Not
  //    Track ») vaut refus, sauf accord donné alors que cette demande était déjà là.
  var asksNotToBeTracked = navigator.globalPrivacyControl === true || navigator.doNotTrack === '1';
  var forThisPage = null;
  var saved = function () {
    var record = forThisPage;
    try {
      var raw = localStorage.getItem(KEY);
      var stored = raw ? JSON.parse(raw) : null;
      var age = stored ? Date.now() - stored.time : -1;
      if (stored && (stored.choice === 'yes' || stored.choice === 'no') && age >= 0 && age < SIX_MONTHS) record = stored;
      else if (raw) localStorage.removeItem(KEY);          // périmé ou illisible : on l'efface
    } catch (error) {
      try { localStorage.removeItem(KEY); } catch (again) { /* enregistrement indisponible */ }
    }
    if (!record) return null;
    if (record.choice === 'yes' && asksNotToBeTracked && !record.signal) return null;
    return record.choice;
  };
  var save = function (choice) {
    forThisPage = { choice: choice, time: Date.now(), signal: asksNotToBeTracked };
    try { localStorage.setItem(KEY, JSON.stringify(forThisPage)); } catch (error) { /* voir plus haut */ }
  };

  // 2. Google Analytics. Les fonctions publicitaires restent coupées ; les cookies sont
  //    valables treize mois.
  var started = false;
  var start = function () {
    window['ga-disable-' + ID] = false;
    if (started) { window.gtag('consent', 'update', { analytics_storage: 'granted' }); return; }
    started = true;
    window.dataLayer = window.dataLayer || [];
    window.gtag = function () { window.dataLayer.push(arguments); };
    window.gtag('consent', 'default', {
      analytics_storage: 'granted', ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied'
    });
    // La durée des cookies est donnée sous les deux formes que Google documente.
    window.gtag('set', 'cookie_expires', THIRTEEN_MONTHS);
    window.gtag('js', new Date());
    window.gtag('config', ID, {
      allow_google_signals: false, allow_ad_personalization_signals: false, cookie_expires: THIRTEEN_MONTHS
    });
    var tag = document.createElement('script');
    tag.async = true;
    tag.src = 'https://www.googletagmanager.com/gtag/js?id=' + ID;
    document.head.appendChild(tag);
  };
  // Refus, accord retiré ou périmé : plus aucun envoi ni cookie depuis cette page, et les
  // cookies de Google Analytics (_ga, _ga_…) sont effacés, quel que soit le domaine où ils
  // ont été déposés (le site avec ou sans « www »).
  var stop = function () {
    window['ga-disable-' + ID] = true;
    if (started) window.gtag('consent', 'update', { analytics_storage: 'denied' });
    var past = '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/';
    var labels = location.hostname.split('.');
    var domains = [];
    for (var i = 0; i < labels.length - 1; i++) {
      domains.push(labels.slice(i).join('.'), '.' + labels.slice(i).join('.'));
    }
    document.cookie.split(';').forEach(function (pair) {
      var name = pair.split('=')[0].trim();
      if (name.indexOf('_ga') !== 0) return;
      document.cookie = name + past;
      domains.forEach(function (domain) { document.cookie = name + past + '; domain=' + domain; });
    });
  };
  // Applique le choix enregistré et le renvoie.
  var apply = function () {
    var choice = saved();
    if (choice === 'yes') start(); else stop();
    return choice;
  };

  // 3. Le bandeau, au bas de l'écran. Il ne bloque pas la page, et ses deux boutons ont le
  //    même poids : refuser est aussi facile qu'accepter.
  var make = function (tag, name, text) {
    var node = document.createElement(tag);
    if (name) node.className = name;
    if (text) node.textContent = text;
    return node;
  };
  var skip = document.querySelector('.skip');   // le lien d'évitement, en tête de page
  var link = null;                              // le lien « Cookies » du pied de page
  var banner = null;
  var watcher = null;
  var openedFromLink = false;
  // La page garde, tout en bas, une marge de la hauteur du bandeau : il ne cache rien.
  var fit = function () {
    document.documentElement.style.setProperty('--consent-h', (banner ? banner.offsetHeight : 0) + 'px');
  };
  // À la fermeture, le clavier revient là d'où il venait : au lien « Cookies », ou au début
  // de la page si le bandeau s'était ouvert tout seul.
  var close = function (byKeyboard) {
    if (!banner) return;
    var hadFocus = banner.contains(document.activeElement);
    if (watcher) watcher.disconnect();
    banner.parentNode.removeChild(banner);
    banner = null;
    fit();
    if (!hadFocus) return;
    if (openedFromLink && link) link.focus();
    else if (byKeyboard && skip) skip.focus();
  };
  var choose = function (choice, byKeyboard) {
    save(choice);
    apply();
    close(byKeyboard);
  };
  var open = function (fromLink) {
    openedFromLink = fromLink;
    if (!banner) {
      banner = make('section', 'consent');
      banner.setAttribute('aria-label', words.label);
      banner.setAttribute('data-nosnippet', '');           // pas dans les extraits des moteurs de recherche
      banner.tabIndex = -1;
      var inner = make('div', 'wrap consent__in');
      var text = make('p', 'consent__text', words.text + ' ');
      var more = make('a', '', words.more);
      more.href = words.page;
      text.appendChild(more);
      var current = saved();
      var now = current === 'yes' ? words.yesNow : (current === 'no' || asksNotToBeTracked) ? words.noNow : '';
      if (now) text.appendChild(make('span', 'consent__now', now));
      var actions = make('p', 'consent__actions');
      [['yes', words.yes], ['no', words.no]].forEach(function (entry) {
        var button = make('button', '', entry[1]);
        button.type = 'button';
        // Un clic déclenché au clavier s'annonce avec « detail » à 0.
        button.addEventListener('click', function (event) { choose(entry[0], event.detail === 0); });
        actions.appendChild(button);
      });
      inner.appendChild(text);
      inner.appendChild(actions);
      banner.appendChild(inner);
      // Placé en tête de page, juste après le lien d'évitement : au clavier ou avec un
      // lecteur d'écran, on le rencontre d'abord.
      if (skip) skip.parentNode.insertBefore(banner, skip.nextSibling);
      else document.body.insertBefore(banner, document.body.firstChild);
      fit();
      if (window.ResizeObserver) { watcher = new ResizeObserver(fit); watcher.observe(banner); }
    }
    // Rouvert par le lien « Cookies » : le clavier arrive sur le bandeau lui-même, pas sur un
    // bouton, pour que la phrase soit lue et qu'aucun choix ne parte par mégarde.
    if (fromLink) banner.focus();
  };

  // 4. Le lien « Cookies » du pied de page rouvre le bandeau, pour changer d'avis.
  var legal = document.querySelector('.foot__legal');
  if (legal) {
    link = make('button', 'foot__cookies', words.cookies);
    link.type = 'button';
    link.addEventListener('click', function () { open(true); });
    legal.insertBefore(link, legal.querySelector('a'));
  }

  // 5. À l'ouverture de la page : on applique le choix enregistré ; sans choix, on pose la
  //    question, sauf si le navigateur demande de ne pas être pisté.
  if (!apply() && !asksNotToBeTracked) open(false);

  // 6. Un choix fait dans un autre onglet, ou sur une autre page avant un retour en arrière,
  //    vaut aussi pour cette page-ci.
  var sync = function () {
    if (apply() && banner) { openedFromLink = false; close(false); }
  };
  window.addEventListener('storage', function (event) { if (event.key === KEY || event.key === null) sync(); });
  window.addEventListener('pageshow', function (event) { if (event.persisted) sync(); });
})();
