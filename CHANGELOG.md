# Changelog

All notable changes to MomentumLab SEO are documented here.
The project follows [Semantic Versioning](https://semver.org/): MAJOR for breaking changes, MINOR for new features, PATCH for fixes.

## [1.22.1] - 2027-01-02

### Fixed
- Addresses that bots read in robots.txt no longer show up as "broken link on /robots.txt". They count as technical requests, and so does every path that robots.txt closes for all crawlers, unless a real link leads there.

## [1.22.0] - 2027-01-02

### Added
- Addresses that were asked for only once are in their own closed part of the 404 list, because bots guess them. An address stays in the list when a link leads to it or a published page has the same address name, and moves up by itself with the second request.
- Search for forgotten copies of the website (`/bak`, `/old-site`, `/test`), `apple-app-site-association` and misread `tel:` or `mailto:` links count as technical requests.

### Changed
- The log keeps 100 entries of each kind: missing pages, single requests and technical requests. The dashboard counts only the missing pages.

## [1.21.0] - 2027-01-02

### Added
- The list of pages not found shows only addresses to look at. Technical requests (bots, browsers, developer tools, image remains of Wix) are in a closed part below. One click moves an address to the list. Recorded addresses are sorted too, nothing is deleted.
- Several addresses of the 404 list can be selected and ignored at once.

### Changed
- The log keeps 100 missing pages and 100 technical requests. Before, technical requests pushed missing pages out of the 100 places.
- The dashboard and the signal for MomentumLab Monitor count only missing pages, no technical requests.

### Fixed
- "Broken link on" appeared although the request only named its own address as origin. The own website with www counted as another website, so the page with the broken link was not recorded.

## [1.20.0] - 2027-01-02

### Added
- Warning on the redirects screen and in the dashboard when a redirect, also a regex or a 410, hides the home page of an active language, for example `/fr`. With MomentumLab Multilingual it appears only once the home page is published in that language.
- Pages with 20 entries each for the redirects and for the list of pages not found. The 404 list showed only the first 30 of up to 100 addresses. Saving keeps the redirects of all pages.

### Changed
- Suggested targets of the 404 list stay cached for the whole list, not only for the addresses shown.

## [1.19.3] - 2027-01-01

### Changed
- The key for AI writing is checked at the provider when it is saved, with a free request for the model list. A refused key is not saved and the previous key stays. If the check gives no clear answer, the key is saved and the message says that it is unchecked.

### Fixed
- The message for a refused key names the provider and leads to the place where the key is stored: the settings or the constant in `wp-config.php`. Missing permissions of a key have their own message.

## [1.19.2] - 2027-01-01

### Changed
- Neue Versionen der MomentumLab-Plugins erscheinen jetzt nach wenigen Minuten in der Update-Liste von WordPress (Lizenz-Bibliothek 1.2.0).

## [1.19.1] - 2027-01-01

### Changed
- AI writing with OpenAI uses `gpt-6-luna` by default. OpenAI switches `gpt-4o-mini` off on 14 January 2027. Websites without a saved model change automatically.
- The update replaces a saved `gpt-4o-mini` once with the default. Administrators see a notice and can use the old model again until the shutdown. Other saved models stay as they are.
- `gpt-6-luna` is asked for little reasoning (`reasoning_effort` low), because reasoning counts towards the output limit of 2000 tokens.

### Fixed
- A model that the provider does not know has its own message with the model name and the way to the setting. OpenAI answers about a missing model are no longer reported as a wrong key.

## [1.19.0] - 2026-12-24

### Added
- Together with MomentumLab Monitor 0.3.0 the plugin reports when the website or its home page is hidden from search engines, with Pro also new 404 addresses and broken links. Only a code and a count are passed on, no addresses. Without the monitor nothing is sent.

## [1.18.1] - 2026-12-23

### Security
- The text of password-protected pages no longer appears in the meta description or the social media tags.
- Redirects with a regular expression: a visitor can no longer change the domain of the target through the address. Rules that take the whole domain from the address, for example `^/go/(.*)` to `https://$1`, no longer redirect.
- Texts with HTML comments or script tags can no longer break the structured data and the page after it.
- When editors may use the SEO screens, only administrators can change this access and the verification codes.
- AI writing: at most 60 requests per user and hour for everyone except administrators (filter `mlab_seo_ai_user_limit`).

### Fixed
- Saving long lists of redirects no longer loses rows when the server limits the number of form fields. An incomplete list is never saved.
- Redirects to themselves are skipped instead of looping.
- Redirects within the website keep the query of the address, for example campaign parameters (filter `mlab_seo_redirect_keep_query`).
- Imported 307 redirects stay 307 when the list is saved.
- Imported texts and AI drafts keep their backslashes.
- robots.txt lists the WordPress sitemap only once.
- Focus keyword check: recognises umlauts written as ae, oe, ue and addresses in other scripts.
- Redirects and the 404 list are usable on phones.
- French and Italian: 86 missing texts added. German for Germany uses ß.

### Changed
- llms.txt, the suggestions of the 404 list and the redirect import need far fewer database queries.
- Uninstalling also removes the remaining caches and the change history.

## [1.18.0] - 2026-12-21

### Added
- Search Console sitemap status using the existing Insights connection and cached report. Explicit administrator recheck uses the same read-only sitemap client and shared refresh lock, with a one-minute cooldown; no API calls during screen rendering or duplicate sign-in.
- Matching website/property validation, clone protection, last-check/download timestamps, processing/error/warning states and neutral unknown/stale states. Alternate sitemap addresses are distinguished from an empty list.
- Shared status component in overview, sitemap, verification and setup, without nested forms or saving unrelated settings. Missing optional verification tags are no longer treated as missing Google verification.
- Contract, role, caching, property-boundary, shared-lock, exception, quota and form-target regression tests. New messages translated into German, French and Italian.

## [1.17.1] - 2026-12-21

### Fixed
- Register setup and legacy screens as hidden admin pages with a matching WordPress dispatch hook. The setup link and activation redirect work without adding a fourth menu item.
- Add regression checks for WordPress's actual screen dispatch, administrator access and all four setup steps, beyond rendering template parts directly.

## [1.17.0] - 2026-12-21

### Added
- Three primary workspaces: Overview, Content and Settings. Four settings categories, plain-language page fields, practical next steps, local Montserrat fonts and responsive keyboard-accessible controls.
- Combined SEO and answer draft overview; existing editor review and explicit publication approval retained.
- Last ten page-sheet SEO edits can be undone, with per-page permissions and refusal to overwrite later field changes. Administrator settings export excludes API, licence and IndexNow keys.
- Navigation/setting-preservation, privacy, export/cache, undo, language-adapter and real rendered-editor/settings regression checks.
- New workflow messages translated into German (including Swiss variants), French and Italian.

### Fixed
- Write the MO hash-table offset required by WordPress’s legacy translation reader, including when no hash table is stored.
- Preserve quoted JSON and backslashes when saving post metadata. Keep internal SEO fields restricted to REST edit context.
- Exclude password-protected pages from sitemap queries; stop exporting page content on private sites or when all relevant post types are excluded. Flush exports on deletion and relevant visibility changes.
- Preserve upstream robots.txt rules. Allowed AI crawlers inherit existing rules instead of receiving an unrestricted Allow directive.
- Apply private/password-protected content restrictions to legacy AI title and translation workflows as well.
- Serialise settings saves, retain visible failures and warn before leaving unsaved changes. Guard editor loading/saving and ignore stale asynchronous responses. Using a draft only discards it after a successful save.

### Performance and compatibility
- Render only the selected segment, load the media picker only where needed and shorten background link-check batches with a time budget between requests.
- Preserve stored option keys, old form/API definitions, legacy screen URLs, editor features and multilingual adapters. No data reset or new frontend font/script request.

## [1.16.0] - 2026-12-21

### Added
- AEO/GEO workspace in AI & crawlers and per-page editor checks for saved indexing/snippet/canonical settings, readable content, answer structure, sources and explicit review dates. Editorial guidance with no ranking or citation guarantees.
- Visible Answer & sources Gutenberg block; summary and source URLs extend the existing WebPage graph without a duplicate schema graph or AI-only markup.
- Optional Pro Claude/Anthropic and OpenAI assistance for answer drafts, FAQs and improvement notes, using existing credentials and consent. Authenticated per-post REST generation/read/discard, private draft storage, content-change checks and explicit editor insertion. No automatic publication.
- English and German UI, including Swiss variants; existing French/Italian translations retained with English fallback for new messages.
- Isolated WordPress/PHP integration matrix, mocked provider contracts and editor workflow regression tests.

### Changed
- Shared AI transport now serialises quota reservations across workers with an expiring database lease and a short cooldown. Fixed provider URLs, no redirects, bounded input/output/HTTP response, 45-second timeout and clear truncated-response errors. Existing models, keys and settings are preserved.
- Unicode character accounting for new API requests. Failed requests retain their allowance reservation. Provider spending limits are still needed for currency budgets.
- New answer content participates in existing content audits, editor checks and AI snippet context.
- Clarified optional llms.txt status, API versus chat subscriptions, data transfer, analytics limits and editorial word-count guidance.

## [1.15.0] - 2026-11-14

### Hinzugefügt
- Seitenliste: «Mit KI schreiben» im Bearbeiten-Feld. Gleicher Ablauf wie im Editor: bis zu 3 Entwürfe mit Zeichenzahl, «Diese Texte verwenden» füllt SEO-Titel und Beschreibung, freigegeben ist es mit «Speichern». Bestehende Entwürfe der Freigabe-Liste erscheinen dort ebenfalls.

### Geändert
- Speichermeldung grösser und klarer: grosse Karte mit Symbol und 17 px Schrift, 6 Sekunden sichtbar, danach bleibt «Gespeichert um HH:MM» im Kopf. Beim Speichern einer Seite in der Seitenliste nennt sie die Seite («Gespeichert: About Us»).
- Fehler beim Speichern in der Seitenliste erscheinen im selben Hinweis statt in einem Browser-Fenster. Sie bleiben stehen.

### Behoben
- Die Speichermeldung lag in der Seitenliste hinter dem Bearbeiten-Feld und war nie zu sehen.
- Shortcodes von Page-Buildern, die in der Anfrage nicht geladen sind (Divi `et_pb_*`, WPBakery `vc_*`), blieben im Text stehen und erschienen als automatische Beschreibung, in der Vorschau und im SEO-Check, in den Daten für die KI, im Wortzähler des Inhalts-Checks, bei der Wortzahl für das Schema und in llms.txt. Text in eckigen Klammern wie [sic] bleibt erhalten.

## [1.14.1] - 2026-11-14

### Hinzugefügt
- KI-Schreibhilfe: Schlüssel im Backend eintragen, pro Anbieter «Schlüssel speichern» und «Schlüssel entfernen». Der Schlüssel wird mit libsodium und den Salts der Website verschlüsselt in einer Option ohne Autoload gespeichert und nur mit den letzten 4 Zeichen angezeigt. Die Konstanten `MLAB_SEO_ANTHROPIC_KEY` und `MLAB_SEO_OPENAI_KEY` in der wp-config.php gelten weiterhin und haben Vorrang. Ändern sich die Salts, muss der Schlüssel neu eingetragen werden.
- Speicherstatus: Nach dem Hinweis oben rechts (4 Sekunden) steht im Kopf der Seite dauerhaft «Gespeichert um HH:MM».

### Behoben
- Bereiche nur für Administratoren (Lizenz, Import, KI-Schreibhilfe) waren über die Speicher-Schnittstelle auch für Redaktoren erreichbar, wenn Redaktoren die SEO-Seiten nutzen dürfen. Das prüft jetzt die Schnittstelle selbst.

## [1.14.0] - 2026-11-14

### Hinzugefügt
- Pro: KI-Schreibhilfe für SEO-Titel und Beschreibungen mit dem eigenen Konto bei Claude (Anthropic) oder GPT (OpenAI). Aus, solange kein Schlüssel, keine Bestätigung und kein Anbieter gesetzt sind.
- Freigabe-Ablauf: Entwurf (bis 3 Varianten), prüfen im Vergleich mit den aktuellen Texten, freigeben oder ablehnen, übersetzen. Die KI ändert nie selbst etwas.
- «Mit KI schreiben» im SEO-Feld: Varianten mit Zeichenzahl. «Diese Texte verwenden» füllt die Felder, freigegeben ist es erst mit dem Speichern der Seite.
- Neue Liste «Seiten › KI-Vorschläge» mit Freigeben, Ablehnen und «Freigeben und Übersetzungsentwürfe erstellen». Die Übersetzungen der Seite (MomentumLab Multilingual, WPML, Polylang) entstehen als Entwürfe auf den übersetzten Seiten und warten in derselben Liste auf die Freigabe. Das Glossar von MomentumLab Multilingual fliesst in die Übersetzung ein, wenn der Filter `mlab_ml_glossary_terms` es liefert.
- «Übersetzungsentwürfe erstellen» auch im SEO-Feld, aus den gespeicherten Texten.
- Einstellungen › KI-Schreibhilfe (nur Administratoren): Anbieter, Modell, Monatslimit in Zeichen, Bestätigung des Auftragsbearbeitungsvertrags. Schlüssel nur als Konstante `MLAB_SEO_ANTHROPIC_KEY` oder `MLAB_SEO_OPENAI_KEY` in der wp-config.php.
- Protokoll der letzten 100 Anfragen (Zeit, Benutzer, Art, Zeichenzahl, Ergebnis), ohne Texte und Schlüssel. Verbrauch pro Monat.
- Übersicht: Hinweis, wenn KI-Entwürfe warten.

## [1.13.0] - 2026-11-14

### Hinzugefügt
- Pro: Software-App als Rich Result (SoftwareApplication) mit Kategorie, Betriebssystem, Preis (auch 0) und Bewertung.
- Einstellungen › Allgemein: «Wer die SEO-Seiten nutzen darf». Standard nur Administratoren, wahlweise auch Redaktoren. Der Filter `mlab_seo_settings_capability` gilt weiterhin und hat Vorrang.
- Hinweis im Editor bei Bewertungen von «LocalBusiness» oder «Organization»: Google zeigt dafür keine Sterne.

### Hinzugefügt
- Link-Vorschläge: «Link einfügen» setzt den Link auf markierten Text im Block-Editor und im klassischen Editor, ohne Markierung als neuer Absatz bzw. an der Cursor-Stelle. «Adresse kopieren» bleibt.
- Entwicklung: `bin/i18n/` mit dem Übersetzungsablauf (Texte listen, .po, .mo, .l10n.php, JSON und .pot erzeugen). Gehört nicht ins ZIP.

### Geändert
- Redaktoren (wenn erlaubt) sehen bei «Pro aktivieren» und bei «Daten übernehmen» den Hinweis, einen Administrator zu fragen, statt eines Links ins Leere.
- Redaktoren (wenn erlaubt) sehen Lizenz und Import nicht und können sie nicht ausführen. Das bleibt Administratoren vorbehalten (Filter `mlab_seo_admin_capability`).
- Pflichtfelder der Rich Results zählen den Wert 0 jetzt als ausgefüllt (wichtig für den Preis gratis).

## [1.12.1] - 2026-11-14

### Geändert
- Übersetzungen (de_CH, de_CH_informal, de_DE, de_DE_formal, fr_FR, it_IT) für alle neuen Texte ab 1.10.0 nachgetragen, 122 Texte pro Sprache. Bestehende Übersetzungen sind unverändert.

## [1.12.0] - 2026-11-14

### Hinzugefügt
- Einrichtungsassistent «Setup» in 4 Schritten (Organisation, Startseite, KI und Bing, Prüfung). Nutzt die bestehenden Felder, speichert automatisch, jeder Schritt lässt sich überspringen. Öffnet einmal nach der Aktivierung (nicht bei Sammel-Aktivierung) und bleibt in der Navigation. Die Übersicht erinnert, bis er abgeschlossen ist.
- Pro: Link-Vorschläge im SEO-Feld. Passende Seiten nach Fokus-Keyword und Titel, ohne bereits verlinkte, Seiten ohne internen Link und Cornerstone-Seiten zuerst. «Adresse kopieren».
- Übersicht: Hinweis auf MomentumLab Insights (Google-Auswertung), wenn Insights aktiv ist. Keine eigene Google-Verbindung in diesem Plugin.

### Behoben
- Deinstallation entfernt jetzt auch die Felder Cornerstone und Rich Results sowie die Liste verwaister Seiten.

## [1.11.2] - 2026-11-14

### Geändert
- Speicherstatus als Hinweis oben rechts, der beim Scrollen sichtbar bleibt: «Speichert …», «Gespeichert» (verschwindet nach 4 Sekunden) und Fehler mit Grund, der stehen bleibt.

### Behoben
- Sitemap-Seite: die Blöcke «Wer erfährt davon» und die Einstellungen berührten sich.

## [1.11.1] - 2026-11-14

### Hinzugefügt
- Sitemap: Bereich «Wer erfährt davon» mit dem Stand für robots.txt, IndexNow (Bing, Yandex, Seznam, Naver) und Google (Search Console).
- Übersicht: Hinweis, wenn IndexNow aus ist.

## [1.11.0] - 2026-11-14

### Hinzugefügt
- Pro: JobPosting-Schema für Google for Jobs. Indeed liest dieselbe Auszeichnung, dazu `directApply`, `identifier`, Beschäftigungsart und Lohn.
- Pro: Rezept-, Kurs- und Bewertungs-Schema (ein Typ pro Seite), mit Hinweis im Editor und in der Übersicht, wenn Pflichtangaben fehlen.
- Pro: Mehrere Fokus-Keywords (bis 5, durch Komma getrennt). Das erste gilt als Hauptkeyword, die weiteren werden im SEO-Check einzeln geprüft.
- Verwaiste Seiten: Liste unter «Seiten › Inhalts-Check» und Hinweis in der Übersicht. Menüs zählen als Link.
- Cornerstone-Inhalte markieren (Erweitert), Filter und Stern in der Seitenliste.
- SEO-Wert in der Admin-Leiste auf der Website und im Editor, mit Links zu Strukturierten Daten und Google-Test. Abschaltbar unter Einstellungen › Allgemein.

## [1.10.1] - 2026-11-14

### Hinzugefügt
- Navigation über alle SEO-Seiten im Kopf jeder Seite.
- Bereich «Strukturierte Daten» unter «Suchauftritt»: welche Schema-Typen ausgegeben werden (Free oder Pro), mit Vorschau des JSON-LD pro Seite und Links zu Google-Test und schema.org-Validator.
- `docs/vergleich-yoast-rankmath.md`: Vergleich mit Yoast und Rank Math, fehlende Funktionen mit Vorschlag Free oder Pro.

## [1.10.0] - 2026-11-14

### Hinzugefügt
- Events: Teilnahmeart (vor Ort, online, gemischt) mit Online-URL, Auftretende oder Referierende. Google und Bing erhalten damit `eventAttendanceMode`, `VirtualLocation` und `performer`.
- Events: Hinweis im Editor, welche Angaben für Google und Bing noch fehlen (nötig und empfohlen).
- Übersicht: Prüfung, ob alle Event-Seiten die nötigen Angaben haben.

### Geändert
- Meldungen anderer Plugins und von WordPress erscheinen über dem Plugin-Kopf statt darin.

## [1.9.2] - 2026-11-10

### Geändert
- Lizenz-Bibliothek 1.1.0: Änderungen auf dem MomentumLab-Lizenzserver kommen sofort an.

### Behoben
- Korrekte Plugin-Version in den Übersetzungsdateien.

## [1.9.1] - 2026-11-10

### Geändert
- Das SEO-Menü steht direkt unter dem Menü „MomentumLab“ von MomentumLab Core, vor „Design“.

## [1.9.0] - 2026-11-10

### Neu
- Ein Lizenzschlüssel für alle MomentumLab-Plugins: SEO nutzt den gemeinsamen MomentumLab License Client (`lib/mlab-license-client`). Ist MomentumLab Core installiert, wird der Schlüssel dort verwaltet und SEO zeigt nur einen Link; ohne Core wird er wie bisher hier eingetragen.
- Pro wird über die eigene Freischaltung `mlab-seo-pro` erkannt. Solange der Lizenzserver diese noch nicht anbietet, gilt weiterhin `mlab-seo`.
- Ein bereits gespeicherter Schlüssel wird automatisch übernommen.

### Behoben
- Ist MomentumLab Core aktiv, kommen die Updates nur noch über den Lizenzserver; SEO richtet dann keinen zweiten Updater mehr ein.

### Schneller
- Die Lizenz wird zweimal täglich im Hintergrund geprüft; im Frontend gibt es nie eine Anfrage.

## [1.8.1] - 2026-11-10

### Behoben
- Die Lizenz-Aktivierung fragt den MomentumLab-Lizenzserver jetzt über seine bestehende Schnittstelle (`mlab-ls/v1/catalog`) an. Vorher lief die Anfrage an eine Adresse, die es nicht gibt, und Pro blieb auch mit gültigem Schlüssel gesperrt.
- Meldungen des Lizenzservers (Schlüssel ungültig, Lizenz nicht aktiv, Website-Limit erreicht) werden direkt angezeigt.

## [1.8.0] - 2026-11-09

### Neu
- Admin im neuen Design: eigene Menüseiten für Übersicht, Seiten, Darstellung in der Suche, KI & Crawler, Sitemap, Weiterleitungen und Einstellungen. Jede Aufgabe ist in höchstens drei Klicks erreichbar. Alte Links auf die frühere Einstellungsseite werden weitergeleitet.
- Übersicht mit SEO-Wert, offenen Aufgaben (jeweils mit direktem Link) und KI-Sichtbarkeit.
- Seitenliste mit Filtern (ohne Beschreibung, schwacher Wert, ungeprüft, noindex), Sammelaktionen und einem Bearbeitungsfenster mit Google- und Social-Media-Vorschau.
- SEO-Seitenleiste im Block-Editor mit Wert, Vorschau und den wichtigsten Feldern.
- Einstellungen speichern automatisch.
- Übersetzungen auf Italienisch und Französisch; Deutsch vervollständigt.

### Schneller
- Weiterleitungen zählen Aufrufe in einer eigenen, nicht automatisch geladenen Option.
- Das 404-Protokoll schreibt höchstens 30-mal pro Minute.
- Die Zahlen der Übersicht kommen aus einer einzigen Abfrage und werden zwischengespeichert.

### Sicherheit
- Die Prüfung im Browser liest Seiteninhalte ohne Skripte auszuführen.
- Das Bearbeitungsfenster schreibt nur freigegebene Felder und prüft die Rechte pro Seite.

## [1.7.0] - 2026-10-30

### Neu
- Mehrsprachige Websites: MomentumLab Multilingual, WPML, Polylang und TranslatePress werden erkannt (`inc/class-multilingual.php`). Die Sprache für Social Media (`og:locale`) und schema.org folgt der Sprache der Seite; die Einstellung «Sprache für Social Media» gilt nur noch für Seiten in ihrer Sprache.
- Startseiten-Adresse (Canonical, `og:url`) und Brotkrumen zeigen auf die Startseite der jeweiligen Sprache. Bei TranslatePress zeigt das Canonical auf die übersetzte Adresse.
- llms.txt listet die Seiten aller Sprachen, gruppiert nach Sprache, mit der Startseite jeder Sprache zuerst.
- `wpml-config.xml` für WPML und Polylang: Websitename, Titel und Beschreibung der Startseite, Titelvorlagen, Brotkrumen-Bezeichnung, Publisher-Name und llms.txt-Texte sind übersetzbar. SEO-Titel, Beschreibung und Social-Texte werden mitübersetzt, noindex und Robots-Regeln kopiert, Canonical und hreflang nie kopiert.
- Der Einstellungshinweis zu hreflang nennt das erkannte Mehrsprachen-Plugin und sagt, wo die Texte übersetzt werden.

## [1.6.1] - 2026-10-25

### Behoben
- Der FAQ-Block im Editor wird über die Übersetzungsdateien übersetzt, wie es die Vorgabe verlangt.

### Intern
- Lange Funktionen in `inc/` gekürzt (Post-Meta, Schema, Meta-Box, Admin-Hinweise), ohne Änderung am Verhalten.

## [1.6.0] - 2026-10-25

### Neu
- Vorlagen für SEO-Titel und Meta-Beschreibung pro Inhaltstyp und Taxonomie (Reiter «Titel & Meta»), mit Variablen wie `%title%`, `%sep%`, `%sitename%`, `%category%` und `%currentyear%`. Die Schreibweise von Rank Math und Yoast wird erkannt.
- noindex und Artikeltyp (schema.org) pro Inhaltstyp. Inhaltstypen mit noindex fehlen in der Sitemap.
- Autoren- und Datumsarchive: indexieren, ausblenden oder abschalten (Weiterleitung auf die Startseite). Leere Kategorien und Schlagwörter sind noindex.
- Schnellbearbeitung (SEO-Titel, Meta-Beschreibung, Fokus-Keyword, noindex) und Mehrfachbearbeitung (noindex) in der Beitragsliste.
- Weitere Robots-Regeln pro Seite: noarchive, nosnippet, noimageindex.
- Hauptkategorie pro Beitrag für Brotkrumen und `%category%`, kürzerer Brotkrumen-Titel pro Seite und Kategorie. Name der Startseite und Trennzeichen der Brotkrumen sind einstellbar.
- Externe Links mit nofollow oder in neuem Tab, fehlende Alternativtexte aus dem Bildtitel, Link zum Original unter jedem Beitrag im RSS-Feed. Alles einzeln einschaltbar.
- Social-Titel, -Beschreibung und -Bild für Kategorien und Schlagwörter.
- WooCommerce-Produkte in schema.org mit Preis, Verfügbarkeit, Marke und Bewertungen. Die eigenen Produktdaten von WooCommerce entfallen, damit es nur einen Eintrag gibt.
- Pro: Weiterleitungen mit regulären Ausdrücken (`^/blog/(.*)$` nach `/news/$1`).
- Pro: Import der Weiterleitungen aus Rank Math und Redirection.

### Geändert
- Der Import aus Rank Math, Yoast und SEOPress übernimmt Hauptkategorie, Brotkrumen-Titel und weitere Robots-Regeln. Titel-Variablen bleiben als Variablen erhalten, statt beim Import ersetzt zu werden.
- Updates laufen über die Update-Funktion von WordPress (Plugin Update Checker). Das Release enthält `mlab-seo.zip`.

### Behoben
- SEO-Felder von Kategorien und Schlagwörtern wurden nicht gespeichert.

## [1.5.0] - 2026-10-25

### Added
- Editor: the Google preview shows rich snippets from the schema.org data of the page: the breadcrumb path in the URL line, the date before the description of blog posts, up to three FAQ questions from FAQ blocks, up to three event dates (Pro) and rating stars from an `aggregateRating` in the additional schema (Pro). Everything updates while typing. A note below the preview names the rich snippets found and says that Google decides itself whether to show them; with FAQ it adds that Google shows FAQ snippets only for a few websites. Pages set to noindex show no rich snippets.

## [1.4.2] - 2026-10-25

### Fixed
- `/sitemap.xml`, `/sitemaps.xml`, `/sitemap_index.xml` and `/sitemap-index.xml` redirect (301) to `wp-sitemap.xml` before WordPress runs its main query. Before, all but `/sitemap.xml` ended in a full 404 page, which on large sites took seconds; Bing Webmaster Tools reported "The request has timed out". Addresses submitted from Yoast SEO or Rank Math (`sitemap_index.xml`) keep working after switching.

### Added
- The Sitemap tab shows the address to submit in Google Search Console and Bing Webmaster Tools.

## [1.4.1] - 2026-10-25

### Fixed
- `wp-sitemap.xml` and its sub-sitemaps are served without the XSL stylesheet of WordPress. Chrome is removing XSLT and showed a warning on these pages. Browsers now show the plain XML; search engines read sitemaps without the stylesheet anyway.

## [1.4.0] - 2026-10-22

### Added
- Pro: 404 watcher. Each logged address gets a suggested target (same address name, a clearly similar address, or the nearest existing parent page) and a one-click "Redirect" button; "Ignore" stops logging an address. The log records where visitors came from: a page of the site (a broken internal link) or another website.
- Pro: broken links. Once a week the links on indexable pages (rendered blocks included) and in visible menus are checked in the background, 15 links per minute, so WP-Cron stays short. Only clear errors count: 404, 410, no answer, and server errors on the own site. Results in the Content tab and as a status message; "Check links now" starts a run.

### Changed
- The 404 log leaves out `/.well-known/` requests and removes addresses that work again (a redirect exists or a page was published there).

## [1.3.0] - 2026-10-10

### Added
- FAQ block (`mlab-seo/faq`): questions and answers as `<details>` accordion, rendered on the server. The questions go into the schema.org graph as FAQPage (on a page of type FAQPage directly into the page node) and into llms-full.txt as headings.
- Image sitemap `/sitemap-images.xml` (social, featured and content images) and video sitemap `/sitemap-videos.xml` (YouTube, Vimeo, uploaded videos), both listed in robots.txt and switchable under Sitemap.
- VideoObject schema for the videos of a page.
- hreflang: list the other languages under General; each page gets a field per language for the address of its translation, plus an optional x-default. Skipped while WPML, Polylang or TranslatePress is active.
- Content tab: indexable pages under 300 words, rated thin below 100 words, with images count and edit links; status warning for thin pages.
- Editor: pages under 100 words count as a problem in the SEO check; FAQ block text counts towards the word checks.

## [1.2.0] - 2026-10-10

### Added
- Import from Yoast SEO, Rank Math, SEOPress and All in One SEO (titles, descriptions, focus keyword, noindex, nofollow, canonical, social fields; categories and tags for Yoast, Rank Math and SEOPress). Title variables are resolved; default patterns are left empty.
- Status warning while another SEO plugin is active.
- SEO title, meta description and noindex for categories, tags and other public taxonomies; noindex terms are left out of the sitemap.
- IndexNow: changed pages are reported to Bing, Yandex, Seznam and Naver right after saving (opt-in, production sites only).
- Breadcrumbs: posts show their category in the schema.org breadcrumbs; visible navigation with `[mlab_seo_breadcrumbs]` or `mlab_seo_breadcrumbs()`.
- Local SEO: more business types, opening hours, map position and price range in the publisher schema.
- Site verification for Google Search Console, Bing, Yandex and Pinterest.
- Social title and description per page.
- Readability checks for long sentences and long paragraphs.
- Blog posts: language, category and word count in the schema.
- Attachment pages redirect to the file (can be switched off).
- Pro: automatic 301 redirect when the address of a published page changes, without chains.
- Filter `mlab_seo_taxonomies`.

### Fixed
- Archive pages 2, 3 … had the title and canonical URL of page 1.
- Locales with a variant (de_CH_informal, de_DE_formal) produced invalid og:locale and inLanguage values.
- Post type archives had no canonical URL.

## [1.1.1] - 2026-10-10

### Added
- Plugin icon (search result with magnifying glass), shown under Dashboard > Updates and in the details dialog.

## [1.1.0] - 2026-10-10

### Added
- Updates from the GitHub releases of this repository: new versions appear under Dashboard > Updates and on the Plugins page, with release notes under "View details", and can be installed with one click or by auto-update.
- Filter `mlab_seo_update_repository` to point the update check at another repository.

## [1.0.0] - 2026-10-10

### Added
- SEO box in the editor: Google preview with pixel check, SEO title, meta description, focus keyword, SEO check with score, social image, noindex, nofollow, canonical URL, page type and llms.txt listing.
- SEO score column in page and post lists.
- Head output: title, meta description, robots directives, canonical for archives, Open Graph and X cards.
- schema.org graph: publisher, website, web page, breadcrumbs, blog posts.
- Settings screen with status checks: general, publisher, AI and crawlers, sitemap, redirects and licence.
- robots.txt with per-crawler AI rules, llms.txt, crawler access check.
- Sitemap tuning: content types, no author pages, no noindex pages, last-modified dates.
- Pro: event schema with sub-events and offers, custom JSON-LD per page, redirect manager, 404 log, llms-full.txt.
- Licence activation with daily check and a 7-day grace period when the licence server cannot be reached.
- German translations (de_DE, de_DE_formal, de_CH, de_CH_informal).
