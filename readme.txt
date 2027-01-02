=== MomentumLab SEO ===
Contributors: momentumlab
Tags: seo, schema, llms.txt, ai, sitemap
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.22.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

SEO, AEO and GEO for WordPress: optimise metadata, structured data and answers, with optional Claude and OpenAI assistance.

== Description ==

Free

* Three clear workspaces: Overview, Content and Settings, with plain-language guidance and optional technical details.
* Guarded undo for the last ten page-list SEO edits and an administrator settings export without secrets.

* AEO/GEO workspace and per-page checks for saved indexing settings, answer structure, references and real review dates. Editorial guidance, no ranking or AI visibility score.
* Answer & sources block: visible answer, source links and optional manually set review date. Summary and citations extend the existing JSON-LD page node.

* SEO title, meta description and focus keyword for every page and post.
* Title and description templates per content type and taxonomy with variables like %title%, %sep%, %sitename%, %category% and %currentyear% (Rank Math and Yoast spelling understood). noindex and article type (schema.org) per content type.
* Quick Edit and Bulk Edit in the post list: SEO title, meta description, focus keyword and noindex.
* More robots rules per page: noarchive, nosnippet, noimageindex.
* Main category per post for breadcrumbs and %category%, and a shorter breadcrumb title per page and term.
* Author and date archives: index, noindex or switched off (redirect to the home page). Empty categories and tags are noindex.
* Links and images: nofollow and new tab for external links, missing alt texts from the image title, a link to the original post in the RSS feed.
* WooCommerce: products in schema.org with price, availability, brand and ratings.
* Google preview with a pixel check for the title (like Google, about 580 px) and rich snippets: breadcrumbs, date, FAQ, event dates and rating stars.
* SEO check with score: title and description length, focus keyword in title, description, first paragraph, URL and subheadings, keyword density, text length, headings, image alt texts, internal and external links, social image. The score shows as a column in the page list.
* Social previews: Open Graph and X cards with a per-page image, featured image or default image.
* schema.org as one JSON-LD graph: publisher (organisation or person, with logo, address and profiles), website, web page with page type, breadcrumbs, blog posts.
* Readability check: long sentences and long paragraphs.
* FAQ block: questions and answers as an accordion, with FAQPage schema for Google, ChatGPT, Perplexity and other AI assistants.
* Content check: lists indexable pages with fewer than 100 (thin) or 300 (short) words, with a warning in the status.
* Image sitemap (/sitemap-images.xml) and video sitemap (/sitemap-videos.xml) for YouTube, Vimeo and uploaded videos, plus VideoObject schema.
* Multilingual websites with MomentumLab Multilingual, WPML, Polylang or TranslatePress: social language, schema.org language, home address and breadcrumbs follow the language of the page, llms.txt lists the pages per language. With WPML and Polylang the website name, home page texts, title templates and llms.txt summary are translatable, and the SEO fields of a page are copied or translated with it (wpml-config.xml).
* hreflang for websites with one site or domain per language (for example DE, EN, FR): the address of each translation per page. Off while a multilingual plugin handles it.
* Social title and description per page, separate from the Google snippet.
* noindex, nofollow and canonical URL per page. Search and 404 pages are noindex.
* SEO title, meta description, noindex, social title, description and image for categories, tags and other taxonomies. Archive pages 2, 3 … get their own title and canonical URL.
* Breadcrumbs with category for posts, in schema.org and as visible navigation: shortcode `[mlab_seo_breadcrumbs]` or `mlab_seo_breadcrumbs()` in the theme.
* Local SEO for local businesses: opening hours, map position and price range in schema.org.
* Site verification for Google Search Console, Bing, Yandex and Pinterest.
* IndexNow: new and changed pages are reported to Bing (also used by ChatGPT search and Copilot), Yandex, Seznam and Naver right after saving.
* Attachment pages redirect to the file.
* Import from Yoast SEO, Rank Math, SEOPress and All in One SEO, with a warning while another SEO plugin is active.
* XML sitemap tuning: choose content types, hide author pages (they expose user names), leave out noindex pages, add last-modified dates.
* robots.txt with an allow or block switch for each AI crawler (GPTBot, ClaudeBot, PerplexityBot, Google-Extended and more).
* llms.txt: a Markdown summary of the website for AI assistants with key facts and all pages, built from the SEO descriptions.
* Access check: requests the home page as Google, Bing, ChatGPT, Claude and Perplexity and reports server-side blocks.
* Status checks: indexing allowed, permalinks, HTTPS, root domain.

Pro (licence key)

* Optional Claude (Anthropic API) and OpenAI drafts for answers, FAQs and editorial improvements. Explicit generation, saved draft, stale-content checks and manual insertion; no automatic publishing.
* Per-post authenticated REST API for generating, loading and discarding AEO/GEO drafts. Fixed provider endpoints, bounded input/output, shared request lease, cooldown and monthly character allowance. Provider billing is separate from Claude.ai and ChatGPT subscriptions.

* Events in Google results: event type, dates, venue, status, tickets, price and sub-events.
* Custom schema.org (JSON-LD) per page, for example FAQ, product or recipe.
* Redirect manager (301, 302, 410) with hit counter and regular expressions.
* Import of redirects from Rank Math and Redirection.
* Automatic redirect when the address of a published page changes.
* 404 log with one-click redirect.
* llms-full.txt: the full text of all pages as Markdown for AI.

Privacy and security

* AEO/GEO drafts send the saved page title, language, at most 6,000 characters of text and up to 10 existing reference URLs to the configured provider only after explicit action. Private and password-protected pages are excluded. Links are not fetched. Provider output can only cite links already supplied by the page and never sets a review date. Inspect all facts and confidential content before sending or publishing.
* AI input is capped at 30,000 characters including instructions and references; provider output is limited to 2,000 tokens and the HTTP response to 64 KiB. Requests time out after 45 seconds and never follow redirects. A site-wide database lease serialises quota reservations. Failed paid requests consume the allowance too. This is not a currency spending limit; also set a budget with your provider.

* No tracking, no external requests except the licence check (key, site URL and plugin version, once a day while a key is set), the access check the administrator starts, IndexNow when switched on (the addresses of changed pages, sent to api.indexnow.org) and the update check against the public GitHub releases of the plugin (when WordPress checks for updates, no site data is sent) and AI writing (Pro), which is off by default: with the key of your own account in wp-config.php and the written confirmation of an administrator, the content of a page (website name, language, title, SEO texts, focus keyword and the first 6,000 characters of the text) is sent to Anthropic (api.anthropic.com) or OpenAI (api.openai.com) when someone presses «Write with AI», and the approved SEO texts when translation drafts are created. Please add the provider to your privacy policy.
* AI drafts never change the website by themselves: a person approves each one. The log keeps time, user, number of characters and result of the last 100 requests, never texts or keys.
* All forms use nonces and capability checks (`manage_options` for settings, `edit_post` for the SEO box). All input is sanitised, all output escaped.

Developer hooks

* `mlab_seo_context` – SEO data of the current request.
* `mlab_seo_meta_tags` – meta tags before output.
* `mlab_seo_schema_graph` – the schema.org graph.
* `mlab_seo_llms_txt` – llms.txt content.
* `mlab_seo_post_types` – post types with the SEO box.
* `mlab_seo_taxonomies` – taxonomies with SEO fields.
* `mlab_seo_settings_capability` – capability for the settings (default `manage_options`).
* `mlab_seo_is_pro` – unlock Pro, for example for agency-hosted sites.
* `mlab_seo_license_endpoint` – licence server URL.
* Define `MLAB_SEO_GITHUB_TOKEN` in wp-config.php to check for updates with a GitHub token (optional, the repository is public).
* Define `MLAB_SEO_KEEP_DATA` as `true` to keep all SEO data when the plugin is deleted.

== Changelog ==

= 1.22.1 =
* Behoben: Adressen, die Bots aus der robots.txt ablesen, stehen in der 404-Liste nicht mehr als «Defekter Link auf /robots.txt», sondern bei den technischen Adressen. Das gilt auch für alle Pfade, die in der robots.txt gesperrt sind, ausser ein echter Link führt dorthin.

= 1.22.0 =
* Neu: Adressen, die nur einmal aufgerufen wurden, stehen in der 404-Liste eingeklappt unter «Einmalige Aufrufe, meist Bots». Oben bleiben sie, wenn ein Link dorthin führt oder es eine Seite mit gleichem Namen gibt. Beim zweiten Aufruf rücken sie von selbst nach oben.
* Neu: Suche nach vergessenen Website-Kopien wie /bak oder /old-site und falsch gelesene Telefonlinks gelten als technisch.

= 1.21.0 =
* Neu: Die Liste «Nicht gefundene Seiten (404)» zeigt nur noch Adressen, die du ansehen solltest. Technische Aufrufe von Bots und Browsern sowie Bildreste alter Wix-Seiten stehen eingeklappt darunter und verdrängen nichts mehr. Falsch eingeordnete Adressen holst du mit einem Klick zurück.
* Neu: Mehrere Adressen lassen sich auf einmal auswählen und ignorieren.
* Dashboard und MomentumLab Monitor zählen nur noch echte nicht gefundene Seiten.
* Behoben: «Defekter Link auf» erschien auch, wenn ein Aufruf nur sich selbst als Herkunft nannte. Die eigene Website mit www galt als fremde Website.

= 1.20.0 =
* Neu: Warnung, wenn eine Weiterleitung die Startseite einer aktiven Sprache verdeckt, zum Beispiel /fr. Sie steht bei den Weiterleitungen und im Dashboard.
* Neu: Die Weiterleitungen und die Liste «Nicht gefundene Seiten (404)» haben Seiten zum Blättern, mit je 20 Einträgen. Bisher zeigte die 404-Liste nur die ersten 30.

= 1.19.3 =
* Der API-Schlüssel für die KI-Schreibhilfe wird beim Speichern direkt beim Anbieter geprüft. Ein falscher Schlüssel wird nicht gespeichert, der bisherige bleibt.
* Behoben: Lehnt der Anbieter den Schlüssel ab, nennt die Meldung den Anbieter und führt an den richtigen Ort, in die Einstellungen oder in die wp-config.php.

= 1.19.2 =
* Neue Versionen der MomentumLab-Plugins erscheinen jetzt nach wenigen Minuten in der Update-Liste von WordPress (Lizenz-Bibliothek 1.2.0).

= 1.19.1 =
* Geändert: Die KI-Schreibhilfe nutzt bei OpenAI neu gpt-6-luna. OpenAI schaltet gpt-4o-mini am 14. Januar 2027 ab.
* Ein gespeichertes gpt-4o-mini wird beim Update einmalig durch den Standard ersetzt, mit Hinweis und Knopf zum Zurückstellen. Andere Modelle bleiben unverändert.
* Behoben: Kennt der Anbieter ein Modell nicht, nennt die Meldung das Modell und den Weg zur Einstellung.

= 1.19.0 =
* Neu: Zusammen mit MomentumLab Monitor meldet das Plugin, wenn die Website oder die Startseite für Suchmaschinen gesperrt ist. Mit Pro auch viele neue 404-Adressen und defekte Links.
* Übermittelt werden nur Kennung und Anzahl, keine Adressen. Ohne den Monitor wird nichts gesendet.

= 1.18.1 =
* Sicherheit: Texte passwortgeschützter Seiten erscheinen nicht mehr in Beschreibung und Social-Media-Angaben.
* Sicherheit: Weiterleitungen mit Regex lassen sich nicht mehr auf fremde Domains umlenken. Strukturierte Daten sind gegen eingeschleusten Code geschützt.
* Sicherheit: Nur Administratoren ändern, wer die SEO-Einstellungen nutzen darf, und die Codes zur Website-Bestätigung.
* Behoben: Lange Weiterleitungslisten werden vollständig gespeichert. Kampagnen-Parameter bleiben bei internen Weiterleitungen erhalten, Endlosschleifen werden verhindert.
* Behoben: Der Fokus-Keyword-Check erkennt Umlaute in der Adresse (ae, oe, ue).
* Weiterleitungen und 404-Liste lassen sich auf dem Smartphone bedienen.
* Französisch und Italienisch vervollständigt.
* Schneller: llms.txt, 404-Vorschläge und Import von Weiterleitungen.

= 1.16.0 =
* AEO/GEO workspace and per-page editorial checks with no ranking guarantees.
* Visible Answer & sources block with matching page summary and citations in the existing JSON-LD graph.
* Optional Pro Claude/Anthropic and OpenAI answer/FAQ drafts, authenticated per-post REST API and explicit editor insertion. No automatic publication.
* Bounded provider requests, shared quota lease, cooldown, stale-draft detection and source allowlisting. Existing settings and API credentials preserved.
* WordPress 6.5/PHP 8.0 and current WordPress/PHP 8.3 integration tests; English and German messages.

= 1.15.0 =
* Seitenliste: «Mit KI schreiben» im Bearbeiten-Feld, neben «Aus dem Seitentext vorschlagen». Gleicher Ablauf wie im Editor: 3 Entwürfe, «Diese Texte verwenden» füllt die Felder, freigegeben wird mit «Speichern».
* Speichermeldung grösser und klarer (grosser Hinweis mit Symbol, 6 Sekunden) und jetzt über dem Bearbeiten-Feld der Seitenliste. Dort war sie bisher verdeckt. Beim Speichern einer Seite steht, was gespeichert wurde.
* Fehler beim Speichern erscheinen im selben Hinweis statt in einem Browser-Fenster und bleiben stehen.
* Behoben: Shortcodes von Page-Buildern (Divi, WPBakery), die in der Anfrage nicht geladen sind, erschienen im Text der Vorschläge, in der automatischen Beschreibung, im Inhalts-Check und in llms.txt.

= 1.14.1 =
* KI-Schreibhilfe: Der Schlüssel lässt sich im Backend eintragen (Einstellungen › KI-Schreibhilfe). Er wird mit den Salts der Website verschlüsselt gespeichert, nie wieder vollständig angezeigt und lässt sich entfernen. Ein Schlüssel in der wp-config.php gilt weiterhin und hat Vorrang.
* Speicherstatus: Nach dem Hinweis oben rechts bleibt im Kopf der Seite «Gespeichert um 14:32» stehen.
* Sicherheit: Bereiche nur für Administratoren (Lizenz, Import, KI-Schreibhilfe) lassen sich auch über die Schnittstelle nur noch von Administratoren ändern.

= 1.14.0 =
* Pro: KI-Schreibhilfe für SEO-Titel und Beschreibungen mit dem eigenen Konto bei Claude oder GPT. Ablauf: Entwurf, prüfen, freigeben, übersetzen. Die KI ändert nie selbst etwas, jede Variante braucht die Freigabe einer Person.
* Neue Liste «Seiten › KI-Vorschläge» mit Vergleich zu den aktuellen Texten, Freigeben, Ablehnen und «Freigeben und Übersetzungsentwürfe erstellen». Übersetzungen sind ebenfalls Entwürfe und warten dort auf die Freigabe.
* Einstellungen › KI-Schreibhilfe: Anbieter, Modell, Monatslimit und Bestätigung des Auftragsbearbeitungsvertrags. Die Schlüssel stehen als Konstanten in der wp-config.php.
* Übersicht: Hinweis, wenn KI-Entwürfe auf die Freigabe warten.

= 1.13.0 =
* Pro: Software-App als Rich Result (SoftwareApplication) mit Preis, Betriebssystem und Bewertung.
* Einstellungen › Allgemein: «Wer die SEO-Seiten nutzen darf» (nur Administratoren oder auch Redaktoren).
* Link-Vorschläge: «Link einfügen» setzt den Link direkt in den Text.
* Lizenz und Import bleiben Administratoren vorbehalten, auch wenn Redaktoren die SEO-Seiten nutzen dürfen.
* Hinweis im Editor, wenn eine Bewertung von einer Firma über sich selbst stammt (Google zeigt dafür keine Sterne).

= 1.12.1 =
* Übersetzungen für alle neuen Texte ab 1.10.0 in Deutsch (CH, DE), Französisch und Italienisch.

= 1.12.0 =
* Einrichtungsassistent «Setup» in 4 Schritten: Organisation, Startseite, KI und Bing, Prüfung. Jeder Schritt überspringbar, speichert automatisch. Startet einmal nach der Aktivierung.
* Pro: Link-Vorschläge im SEO-Feld: passende, noch nicht verlinkte Seiten, Seiten ohne internen Link zuerst.
* Übersicht: Hinweis auf MomentumLab Insights für die Google-Auswertung, wenn Insights aktiv ist.
* Deinstallation entfernt jetzt auch Cornerstone, Rich Results und die Liste verwaister Seiten.

= 1.11.2 =
* Speicherstatus als Hinweis oben rechts, der beim Scrollen sichtbar bleibt: Speichern, Gespeichert, Fehler mit Grund.
* Abstand zwischen den Blöcken auf der Sitemap-Seite.

= 1.11.1 =
* Sitemap: Übersicht, welche Suchmaschinen wie informiert werden (robots.txt, IndexNow, Google über die Search Console). Hinweis in der Übersicht, wenn IndexNow aus ist.

= 1.11.0 =
* Pro: Stellenanzeigen (JobPosting) für Google for Jobs und Indeed, Rezept, Kurs und Bewertung als Rich Results pro Seite, mit Hinweis auf fehlende Pflichtangaben.
* Pro: Bis zu 5 Fokus-Keywords pro Seite, mit Prüfung jedes Keywords.
* Verwaiste Seiten: Liste der Seiten ohne internen Link, mit Hinweis in der Übersicht.
* Cornerstone-Inhalte markieren, mit Filter in der Seitenliste.
* SEO-Wert der Seite in der Admin-Leiste (abschaltbar unter Einstellungen).

= 1.10.1 =
* Navigation über alle SEO-Seiten im Kopf.
* Neu: Bereich «Strukturierte Daten» unter «Suchauftritt» mit Übersicht der Schema-Typen (Free/Pro) und Vorschau des JSON-LD pro Seite.

= 1.9.2 =
* Lizenz-Bibliothek 1.1.0: Änderungen auf dem MomentumLab-Lizenzserver kommen sofort an.
* Behoben: Korrekte Plugin-Version in den Übersetzungsdateien.

= 1.9.1 =
* Geändert: Das SEO-Menü steht direkt unter „MomentumLab“.

= 1.9.0 =
* Neu: Ein Lizenzschlüssel für alle MomentumLab-Plugins; mit MomentumLab Core wird er zentral verwaltet.
* Neu: Pro über die Freischaltung „mlab-seo-pro“ (bis zur Umstellung gilt weiterhin „mlab-seo“).
* Behoben: Mit MomentumLab Core kommen Updates nur noch über den Lizenzserver.

= 1.8.1 =
* Behoben: Die Lizenz wird wieder erkannt. Pro wird mit einem gültigen Schlüssel freigeschaltet, und die Meldungen des Lizenzservers erscheinen direkt im Backend.

= 1.8.0 =
* Neu: Admin im neuen Design mit eigenen Menüseiten (Übersicht, Seiten, Darstellung in der Suche, KI & Crawler, Sitemap, Weiterleitungen, Einstellungen), jede Aufgabe in höchstens drei Klicks.
* Neu: Seitenliste mit Bearbeitungsfenster, Filtern und Sammelaktionen; SEO-Seitenleiste im Block-Editor.
* Neu: Übersetzungen auf Italienisch und Französisch.
* Schneller: Weiterleitungen und 404-Protokoll schreiben nicht mehr in automatisch geladene Optionen.

= 1.7.0 =
* Neu: Mehrsprachige Websites mit MomentumLab Multilingual, WPML, Polylang oder TranslatePress. Sprache für Social Media und schema.org, Startseiten-Adresse und Brotkrumen folgen der Sprache der Seite.
* Neu: llms.txt listet die Seiten nach Sprache gruppiert.
* Neu: wpml-config.xml für WPML und Polylang: Websitename, Startseitentexte, Titelvorlagen und llms.txt-Zusammenfassung sind übersetzbar, SEO-Felder werden beim Übersetzen kopiert oder übersetzt.

= 1.6.1 =
* Behoben: Der FAQ-Block im Editor wird über die Übersetzungsdateien übersetzt.
* Intern: Lange Funktionen gekürzt, keine Änderung am Verhalten.

= 1.6.0 =
* Neu: Vorlagen für SEO-Titel und Meta-Beschreibung pro Inhaltstyp und Taxonomie, mit Variablen wie %title%, %sep% und %sitename%.
* Neu: noindex und Artikeltyp pro Inhaltstyp. Autoren- und Datumsarchive lassen sich ausblenden oder abschalten, leere Kategorien sind noindex.
* Neu: Schnellbearbeitung und Mehrfachbearbeitung in der Beitragsliste.
* Neu: weitere Robots-Regeln pro Seite (noarchive, nosnippet, noimageindex).
* Neu: Hauptkategorie pro Beitrag und kürzere Titel für die Brotkrumen.
* Neu: externe Links mit nofollow oder in neuem Tab, fehlende Alternativtexte aus dem Bildtitel, Quellenlink im RSS-Feed.
* Neu: Social-Titel, -Beschreibung und -Bild für Kategorien und Schlagwörter.
* Neu: WooCommerce-Produkte mit Preis, Verfügbarkeit und Bewertungen in schema.org.
* Neu (Pro): Weiterleitungen mit regulären Ausdrücken und Import der Weiterleitungen aus Rank Math und Redirection.
* Der Import aus Rank Math, Yoast und SEOPress übernimmt jetzt auch Hauptkategorie, Brotkrumen-Titel und weitere Robots-Regeln. Titel-Variablen bleiben erhalten.
* Updates laufen über die Update-Funktion von WordPress.
* Fix: SEO-Felder von Kategorien und Schlagwörtern werden wieder gespeichert.

= 1.5.0 =
* New: the Google preview shows rich snippets as Google may display them: breadcrumb path instead of the URL, date for blog posts, FAQ questions, event dates (Pro) and rating stars from the additional schema (Pro). A note below the preview lists the rich snippets the page provides.

= 1.4.2 =
* Fix: common sitemap addresses (/sitemap.xml, /sitemaps.xml, /sitemap_index.xml, /sitemap-index.xml) now redirect straight to wp-sitemap.xml instead of ending in a slow 404 page. Bing Webmaster Tools reported a timeout for such addresses.
* The Sitemap tab shows the address to submit in Google Search Console and Bing Webmaster Tools.

= 1.4.1 =
* Fix: the XML sitemap no longer uses an XSL stylesheet, so Chrome no longer warns that XSLT is being removed. Browsers show the plain XML; search engines are not affected.

= 1.4.0 =
* New (Pro): 404 watcher. Each missing address gets a suggested target and a one-click redirect; "Ignore" stops logging an address. Shows where visitors came from (broken link on a page of the site, or another website).
* New (Pro): broken links. Links on indexable pages and in visible menus are checked weekly in the background, in small batches.

= 1.3.0 =
* New: FAQ block with FAQPage schema.
* New: image and video sitemaps, VideoObject schema for embedded videos.
* New: hreflang links to the translations of a page.
* New: content check for thin pages (Settings › SEO › Content) and a stricter word check in the editor.

= 1.2.0 =
* New: import from Yoast SEO, Rank Math, SEOPress and All in One SEO.
* New: SEO title, meta description and noindex for categories, tags and other taxonomies.
* New: IndexNow, breadcrumbs, local SEO, site verification, social title and description, readability check.
* New (Pro): automatic redirect when a page address changes.
* Fix: own title and canonical URL for archive pages 2, 3 …; language codes like de_CH_informal are output as de_CH.

= 1.1.1 =
* New: plugin icon, shown under Dashboard > Updates and in the details dialog.

= 1.1.0 =
* New: WordPress checks the GitHub releases of the plugin for updates. New versions appear under Dashboard > Updates and on the Plugins page and can be installed with one click or by auto-update.

= 1.0.0 =
* First release.
