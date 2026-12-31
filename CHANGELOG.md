# Changelog

Newest first. The rules are in [VERSIONING.md](VERSIONING.md).

## 2.2.1 — 2026-12-31

### Changed

- The contact form is protected against automatic spam. A message is accepted only when it comes from the contact page itself, opened at least three seconds earlier: a robot that reads the page and writes straight to the script behind the form, as the two spams of 31 December did, is turned away. A robot that drives a real browser still gets through.
- A message that looks like spam is still delivered, with "[Indésirable ?]" at the start of its subject, so that the mailbox can sort it. Several signs have to add up: a throwaway link, the vocabulary of the spams received, a subject in capitals that promises dollars, no type of work ticked. A link on its own, or a budget in francs, does not count against a client. Nothing is thrown away because of what it says.
- The form now needs JavaScript. Without it the send button stays inactive and the page gives the e-mail address.
- If the server does not answer, the form stops waiting after 25 seconds and shows the e-mail address, instead of showing "Sending…" for ever.

## 2.2.0 — 2026-12-30

### Changed

- The home page has a new slogan, in the three languages: "Translated with AI? Let me check the French.", « Traduit avec l'IA ? Je vérifie le français. », "Mit KI übersetzt? Ich prüfe das Französisch." It replaces "Your texts, in polished French."
- The introduction says what is on offer: from a simple check to a full rewrite, or a translation from scratch.
- Among the services, revision now comes first, followed by post-editing and translation. Revision speaks to people who have translated a text with AI and want it checked against the original.
- The descriptions shown by search engines follow the new message. The page titles stay the same.
- On phones, the slogan fits on two lines.

### Added

- On the contact page, the list of what helps to make an accurate quote now includes the AI translation, if there is one.
- The project now holds the texts and pictures for the Facebook page (`social-media/facebook/`). They are not part of the website.

## 2.1.0 — 2026-12-30

### Added

- The site can measure its traffic with Google Analytics, only for visitors who agree. On a first visit, a banner at the bottom of the page asks; "Accept" and "Decline" carry the same weight. Without agreement, nothing is loaded from Google and no cookie is set.
- A "Cookies" link in the footer of every page reopens the choice, which is kept for six months. A browser that asks not to be tracked is taken as a refusal, without a banner. A choice made in one tab applies at once to the other open pages of the site.
- The legal notice explains the measurement in the three languages: what Google receives, for how long, and how to change one's mind.

### Changed

- The redirect to `https://www.valaistraductions.ch` is now permanent. It was temporary in 2.0.1, until it had been checked on the host.
- The security settings now admit the Google addresses that Google Analytics needs. Nothing else is loaded from outside the site.

## 2.0.1 — 2026-12-30

### Fixed

- A visitor who arrives without `https` or without `www` is now sent to `https://www.valaistraductions.ch`. Until now the site could still be read without `https`, and with or without `www`.
- On the bloopers pages, a screenshot that is already shown at its full size is no longer a link that does nothing.

### Changed

- On the bloopers pages, a line under each reduced screenshot says that it can be enlarged.
- The three heaviest screenshots of the bloopers are much lighter: the French page loads about 430 KB less.
- The titles of the three home pages start with the speciality instead of the name, and their descriptions are shorter: search engines no longer cut off the speciality.
- The bloopers no longer carry dates.
- In French, the colon and the quotation marks (« ») take the thin space, like `?`, `!` and `;`.
- "Reviser" and "Revisor" replace "proofreader" and "Korrektor" on the English and German "About" pages.
- The contact form stops sending after 10 messages in an hour or 40 in a day, and then shows the e-mail address instead. A message sent less than three seconds after the page was opened is marked as doubtful, like one that fills the hidden trap field; doubtful messages may use only half of these places.
- After a new version, browsers load the new styles at once instead of up to a day later.
- Three security settings: the pages load and run only what comes from the site itself, cannot be shown inside another site, and never ask for the camera, the microphone or the location.

## 2.0.0 — 2026-12-30

The site rebuilt without WordPress. It keeps the look of the old site and its content, in a lighter and faster form. Version 1 was the WordPress site, online from 2019.

### Added

- A German version of every page, next to French and English.
- Five services on the home page: translation, post-editing, revision, localisation and quality assurance. Localisation shows a few differences between Swiss French and the French of France.
- A "Fields" section on the home page: IT and software, tourism, retail, mountains and outdoors.
- Key facts on the "About" page: languages, background, fields, tools, CV on request.
- On the contact page, what to send for an accurate quote.
- A legal notice and data protection page, linked from every footer.
- The version of the site in the footer of every page.
- The "About" page in French, which was empty on the old site, with the three assignments it showed in English.
- Two bloopers translated into French (the map of Iceland and the software update planned for 2033): the French bêtisier now has six stories.
- A click on a bloopers screenshot that is shown smaller than it is opens it at full size.
- A small bouquetin stands on the skyline next to the flag, as on the car.
- An e-mail address on every page. E-mail is now the main way to get in touch.

### Changed

- The mountain skyline under the header is now sharp at any screen size and drifts slowly while the page scrolls.
- The logo is drawn from the designer's vector file and stays sharp at any size. Text is set in Lato, the font of the logo.
- The site adapts to phones and tablets.
- The tagline is now "Services linguistiques" ("Language services", "Sprachdienstleistungen").
- The contact form lists the new services and no longer asks for a captcha. A line under it says what happens to the message.
- All bloopers are on one page, each with its date and its photograph.
- A visitor whose browser is neither in French nor in German arrives on the English pages.
- The assignments no longer carry dates.
- A few typos in the English texts are corrected.

### Removed

- The "About" block and the portrait on the home page. They are on the "About" page only.
- The interpreting service.
- The phone number, except as a line of the postal address.
- The empty "Blog" page. Its address now leads to the bloopers.
- Comments under the bloopers.

Old addresses (`/about/`, `/fr/a-propos/`, each blog post, …) lead to the matching new page.
