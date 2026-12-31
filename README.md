# valaistraductions.ch

Site for [Valais Traductions](https://www.valaistraductions.ch) — Philippe Noth, freelance translator (German and English into French) in Guttet, Valais, Switzerland.

Static, in three languages (French, English, German), with no framework and no build step: HTML, one stylesheet, a few small scripts, and one PHP script for the contact form. It replaces the former WordPress site and keeps its look: the logo, the black and grey mountain skyline with its small Swiss flag, the photographs, white, black and the red of the Valais.

## Folders

How the project is organised is described in [PROJECT_STRUCTURE.md](PROJECT_STRUCTURE.md) (in French). In short:

```
site/        The website. This folder, and only this one, goes on the server.
assets/      Source material. input/ holds what the owner supplies, untouched: the images of the
             WordPress site (images/), the designer's logo files and brand guideline (logo Dario/),
             photos of the car lettering (photos/). generated/ is for full-size originals made by
             an image tool. Kept on the owner's computer, not in this repository.
social-media/ Texts and pictures for the Facebook page (facebook/). Does not go on the server.
archive/     What is no longer used (see archive/LISEZ-MOI.txt).
```

Inside `site/`:

```
index.html      Entry page: sends the visitor to fr/, en/ or de/
404.html        Page for addresses that do not exist
.htaccess       Apache: https and www, language of the entry page, old WordPress addresses, 404,
                security settings, cache
contact.php     Contact form handler (sends an e-mail)
robots.txt      For search engines
sitemap.xml     List of the twelve pages, with their versions in the other languages
fr/             index.html  betisier.html     a-propos.html   contact.html  mentions-legales.html
en/             index.html  bloopers.html     about.html      contact.html  legal-notice.html
de/             index.html  stilblueten.html  ueber-mich.html kontakt.html  impressum.html
css/style.css   All styles; colours, fonts and sizes are at the top
js/script.js    Skyline movement on scroll, screenshot zoom, contact form
js/langue.js    Used by index.html only: picks the language when the site runs without .htaccess
js/mesure.js    Google Analytics, loaded only if the visitor agrees: consent banner, "Cookies" link
fonts/          EB Garamond, Lato (regular, semibold, italic) and a one-character font for the
                French thin no-break space, all served from the site itself
images/         Logo (vector), skyline, flag and bouquetin, photographs, bloopers screenshots
```

The same page exists in each language folder. A change to a text, to the header or to the footer has to be made in all three. The footer of every page carries the version (`valaistraductions.ch vX.Y.Z, YYYY`), and so do the addresses of the stylesheet and of the scripts (`style.css?v=X.Y.Z`).

## Design

- **The skyline.** The banner of the old site was redrawn as two vector layers (`images/crete-avant.svg`, `images/crete-arriere.svg`), with the flag as a separate image and, next to it, the bouquetin of the car lettering (`images/bouquetin.svg`, taken from the designer's PDF). It sits under the header of every page and drifts slowly while the page scrolls, the back ridge more slowly than the front one. Every black area starts with it. With "reduce motion" switched on in the visitor's system, it stays still.
- **Colours.** White, black, the grey of the back ridge, and the red of the three stars in the logo (`#E30613`), used for buttons, the current page in the menu and the star in front of each service.
- **Logo.** `images/logo.svg` and `images/logo-blanc.svg` come straight from the designer's vector files, so they stay sharp at any size.
- **Type.** EB Garamond for titles and introductions, Lato (the font of the brand guideline) for running text. `fonts/espace-fine.woff2` holds a single character: the thin no-break space that French puts before `?`, `!`, `;` and `:` and inside « ». Lato's own is as wide as a normal space.
- **Photographs.** The service, assignment and bloopers photographs are the stock images of the old site. The four "Fields" photographs on the home page (`images/domaine-*.webp`) were generated for the November 2026 attempt and are reused from the archive. The book photograph on the "About" page (`images/livres.webp`) comes from noth.ch.
- **Contact.** E-mail is the main channel (`contact@valaistraductions.ch`). The phone number only appears inside the postal address.
- **Audience measurement.** Google Analytics 4, loaded by `js/mesure.js` only after the visitor agrees in a banner at the bottom of the page. The choice is kept six months in the visitor's browser and can be changed with the "Cookies" link of the footer; a browser that asks not to be tracked counts as a refusal. The measurement ID is the constant `ID` at the top of that file: if it is emptied, there is no banner and no measurement, and the legal notice has to lose its section on the measurement.

## Running locally

```powershell
php -S localhost:8124 -t site
```

Then open <http://localhost:8124>. The contact form needs a mail server, so locally it answers with its error message. PHP's own server ignores `.htaccess`: the redirect to `https://www.`, the language redirect, the old addresses, the 404 page and the security settings only work on the real host.

## Putting it online

Copy the **contents** of `site/` to the web root of an Apache host with PHP. Nothing else from the project goes on the server.

The contact form sends to `contact@valaistraductions.ch` (`MAIL_TO` at the top of `site/contact.php`). Before going live, check `MAIL_FROM` just below it: it must be an address of the hosting domain. The form stops sending after 10 messages in an hour or 40 in a day (`MAX_PER_HOUR` and `MAX_PER_DAY`, same place) and then shows the e-mail address instead; it counts sending times only, in the server's temporary folder.

Against spam, the form has two barriers, both in `site/contact.php`. A message is accepted only with a token that the contact page fetched from `contact.php` at least three seconds earlier (`TOKEN_MIN_AGE`, `TOKEN_MAX_AGE`); the key that signs the tokens is derived from the file as it sits on the server, so nothing secret is in this repository. This is why the form needs JavaScript; it stops robots that post without running the page, not robots that drive a real browser. Then `looksLikeSpam` adds up signs (trap field filled, throwaway link, spam vocabulary, link in the name or subject, foreign alphabet, no type of work ticked, long subject in capitals, an amount in dollars): from three points, the message is sent with "[Indésirable ?]" in its subject and may use only half of the places above. Nothing is dropped because of its content.

`site/.htaccess` sends every visitor to `https://www.valaistraductions.ch`. After an upload, check that `http://valaistraductions.ch` arrives there and that the pages still open: a mistake in these rules can make the whole site unreachable. The two rules are permanent redirects (301), checked on the host on 30 December 2026. Browsers remember a 301 for good: before changing these rules, go back to 302 until the new ones are checked.

The legal notice says that the site and the mailbox are hosted in Switzerland by Infomaniak. If the host or the mail provider changes, that page has to be updated in the three languages. It also describes the audience measurement (Google Analytics, cookies valid thirteen months, choice kept six months, advertising features off): if `js/mesure.js` or the settings of the Google Analytics property change, that section has to follow.

`.htaccess` redirects the old WordPress addresses (`/about/`, `/fr/a-propos/`, the blog posts, …) to their new place, so existing links and search results keep working.

Versions and release notes: see [VERSIONING.md](VERSIONING.md) and [CHANGELOG.md](CHANGELOG.md).
