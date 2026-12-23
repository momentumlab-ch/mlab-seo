<img src="assets/img/icon-128x128.png" width="64" height="64" alt="" align="right">

# MomentumLab SEO

SEO, AEO und GEO für WordPress: Metadaten, strukturierte Daten und hilfreiche Antworten optimieren – optional unterstützt durch Claude und OpenAI.

| | |
|---|---|
| Aktuelle Version | 1.18.1 |
| WordPress | ab 6.5, getestet bis 7.2 |
| PHP | ab 8.0 |
| Lizenz | GPL-2.0-or-later |
| Sprachen | Englisch, Deutsch (de_DE, de_DE_formal, de_CH, de_CH_informal) |

## AEO, GEO und optionale KI-Unterstützung

Unter **SEO › Inhalte › Antworten für KI-Suche** stehen Zugänglichkeit, Unternehmensangaben, Inhaltsprüfung und Erfolgsmessung zusammen. Im SEO-Feld jeder Seite gibt es denselben Prüfbereich. Die Prüfung liest gespeicherte Daten, macht keine externen Anfragen und verspricht keine Rankings oder KI-Erwähnungen.

Der neue Gutenberg-Block **Antwort & Quellen** zeigt Antworten, Quellenlinks und optional ein tatsächliches Prüfdatum sichtbar auf der Seite. Zusammenfassung und Quellen ergänzen den bestehenden JSON-LD-Graphen. Der FAQ-Block bleibt verfügbar. llms.txt ist optional und verbessert keine Google-Rankings.

Mit **Pro** lassen sich über die bestehende Anthropic- oder OpenAI-Anbindung Antwortentwürfe, passende FAQs und Verbesserungsideen erstellen. Dazu unter **SEO › Einstellungen › KI-Unterstützung** Anbieter, eigenen API-Schlüssel, Zustimmung und Monatslimit einrichten. Ein Claude.ai- oder ChatGPT-Abonnement ersetzt keinen API-Zugang; dessen Abrechnung ist separat.

Im Seiteneditor: speichern, Datenversand bestätigen, **KI-Entwurf erstellen**, Fakten prüfen und bewusst in den Blockeditor einfügen. Danach lassen sich die Blöcke bearbeiten und normal speichern oder veröffentlichen. Im klassischen Editor kann der geprüfte Text kopiert werden. Geänderte gespeicherte Inhalte machen einen Entwurf ungültig. Es gibt keine automatische Veröffentlichung.

Details zu Datenschutz, API, Grenzen und Tests: [docs/aeo-geo.md](docs/aeo-geo.md).

## Installation

1. Die neueste `mlab-seo.zip` herunterladen aus den [Releases](https://github.com/momentumlab-ch/mlab-seo/releases).
2. In WordPress unter **Plugins › Installieren › Plugin hochladen** die ZIP-Datei wählen und installieren.
3. Das Plugin aktivieren. Die Einstellungen erscheinen im Menü **SEO**.

## Updates

Updates laufen über die Update-Funktion von WordPress mit dem [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker) (`lib/plugin-update-checker/`, eingebunden in `inc/updater.php`):

- WordPress fragt das neueste Release dieses Repos ab. Als Update gilt nur die angehängte Datei `mlab-seo.zip`.
- Neue Versionen erscheinen unter **Dashboard › Aktualisierungen** und auf der Plugin-Seite, mit Changelog unter «Details ansehen». Auto-Updates lassen sich pro Plugin einschalten.
- Das Repo ist öffentlich, ein Token ist nicht nötig. Optional (etwa bei vielen Websites hinter einer IP) in `wp-config.php`: `define( 'MLAB_SEO_GITHUB_TOKEN', '…' );`
- Websites mit 1.4.x und 1.5.0 suchen mit dem alten Updater noch nach `mlab-seo-<version>.zip`. Die Release-Action hängt diese Datei deshalb zusätzlich an. Ab 1.6.0 übernimmt der Plugin Update Checker.

### Neue Version veröffentlichen

1. Version in `mlab-seo.php` erhöhen (Header `Version` und Konstante `MLAB_SEO_VERSION`), dazu `Stable tag` und Changelog in `readme.txt` sowie einen Abschnitt in `CHANGELOG.md`.
2. Änderungen in `main` mergen.

Die GitHub Action [`release.yml`](.github/workflows/release.yml) läuft bei jedem Push auf `main`. Gibt es für die Version noch kein Release, baut sie `mlab-seo.zip` (ohne die Dateien aus `.distignore`), prüft Header, Konstante und `Stable tag`, erstellt Tag und Release `v<version>` und nimmt die Notizen aus dem passenden Abschnitt in `CHANGELOG.md`. Die Action lässt sich auch von Hand starten (**Actions › Release › Run workflow**).

## Aufbau des Repos

```
mlab-seo.php         Plugin-Datei mit Header und Version, lädt die Module
inc/                 PHP-Klassen, options.php (alle Einstellungen), updater.php
parts/               Vorlagen für Einstellungen, SEO-Box und Kategorie-Felder
assets/              JavaScript, CSS und Plugin-Icon (img/)
bin/i18n/            Übersetzungen: `python3 bin/i18n/build.py --missing` listet neue Texte, `python3 bin/i18n/build.py` schreibt .po, .mo, .l10n.php, JSON und .pot
languages/           Übersetzungen (.pot, .po, .mo, .l10n.php, .json für JavaScript)
lib/                 Plugin Update Checker
readme.txt           Readme im WordPress-Format
CHANGELOG.md         Änderungen pro Version
.github/workflows/   Release-Action
```

Prüfen mit PHPCS: `phpcs --standard=phpcs.xml.dist .`

Funktionen, Hooks und Datenschutz sind in [`readme.txt`](readme.txt) beschrieben, die Änderungen pro Version in [`CHANGELOG.md`](CHANGELOG.md).

## Versionen

| Version | Datum | Änderungen |
|---|---|---|
| 1.7.0 | 2026-10-30 | Mehrsprachige Websites mit MomentumLab Multilingual, WPML, Polylang und TranslatePress: Sprache, Startseiten-Adresse und Brotkrumen pro Sprache, llms.txt nach Sprachen, wpml-config.xml |
| 1.6.1 | 2026-10-25 | FAQ-Block im Editor über Übersetzungsdateien, interne Aufräumarbeiten |
| 1.6.0 | 2026-10-25 | Titel-Vorlagen mit Variablen, Schnellbearbeitung, Robots-Regeln, Hauptkategorie, Archive, Link- und Bild-Filter, WooCommerce-Schema, Regex-Weiterleitungen und Import aus Rank Math, Updates über Plugin Update Checker |
| 1.5.0 | 2026-10-25 | Rich Snippets in der Google-Vorschau |
| 1.4.2 | 2026-10-25 | Gängige Sitemap-Adressen leiten direkt auf wp-sitemap.xml weiter |
| 1.4.1 | 2026-10-25 | Sitemap ohne XSL-Stylesheet (keine XSLT-Warnung in Chrome) |
| 1.4.0 | 2026-10-22 | 404-Wächter mit 1-Klick-Weiterleitung, Prüfung defekter Links |
| 1.3.0 | 2026-10-10 | FAQ-Block mit Schema, Bilder- und Video-Sitemap, hreflang, Inhalts-Check für dünne Seiten |
| 1.2.0 | 2026-10-10 | Import aus Yoast, Rank Math, SEOPress und AIOSEO, SEO für Kategorien, IndexNow, Breadcrumbs, Local SEO, Social-Titel, Lesbarkeits-Check |
| 1.1.1 | 2026-10-10 | Plugin-Icon |
| 1.1.0 | 2026-10-10 | Automatische Updates aus den GitHub-Releases |
| 1.0.0 | 2026-10-10 | Erste Version |

## Lizenz

GPL-2.0-or-later, siehe [LICENSE](LICENSE).


## Einfache Bedienung

Die Hauptnavigation besteht aus **Übersicht**, **Inhalte** und **Einstellungen**. Unter Einstellungen stehen Website, Suchmaschinen, KI-Unterstützung und Erweitert bereit. Einrichtung, Weiterleitungen, Sitemap, Import, Lizenz und alle bisherigen Felder bleiben erreichbar; gespeicherte Optionen werden nicht migriert oder zurückgesetzt.

Die Übersicht nennt konkrete nächste Schritte. Der Seiteneditor erklärt Titel und Beschreibung in Alltagssprache, zeigt eine unverbindliche Suchvorschau und warnt vor dem Verwerfen ungespeicherter Änderungen. KI-Vorschläge brauchen weiterhin eine bewusste Freigabe. SEO- und Antwortentwürfe stehen gemeinsam unter Inhalte › KI-Entwürfe; Antworten werden im WordPress-Editor geprüft und eingefügt.

Über „Letzte Änderungen“ lassen sich die letzten zehn Änderungen aus dem Seitenlisten-Editor je Seite zurücknehmen. Spätere Änderungen an denselben Feldern blockieren das Zurücksetzen. Automatisch berechnete Bewertungen erzeugen keinen Verlauf. Unter Einstellungen › Erweitert › Import steht ein Export der allgemeinen Einstellungen ohne API-/Lizenzschlüssel und ohne IndexNow-Schlüssel bereit. Er ersetzt kein vollständiges Website-Backup und umfasst keine Seiteninhalte oder einzelnen SEO-Felder.

Nur der geöffnete Bereich wird gerendert. Medienverwaltung und Schriftdateien werden nur bei Bedarf im Backend geladen. Die enthaltene Montserrat-Teilmenge wird lokal ausgeliefert; die Lizenz liegt unter assets/fonts/OFL.txt.

Tests: `node tests/visibility.test.cjs`; danach WordPress-Tests gemäss `.github/workflows/tests.yml` und `NODE_PATH=<Test-Abhängigkeiten> node tests/workflows.test.cjs`. Die zusätzlichen DOM-Tests benötigen jsdom und jQuery sowie die von WordPress erzeugte Datei tests/workflows-ui.result.json. Sprachtests prüfen den Adaptervertrag; ein Staging-Test mit den tatsächlich eingesetzten Sprachplugins bleibt zusätzlich erforderlich.


## Search Console über Insights

Die Sitemap-Anzeige übernimmt den gespeicherten Bericht der aktiven MomentumLab-Insights-Installation. Eine zweite Anmeldung, neue Schlüssel oder ein zusätzliches Tracking sind nicht nötig. SEO liest dafür die vorhandenen Funktionen `mlab_insights_settings()` und `mlab_insights_report()`. Für „Jetzt prüfen“ nutzt es `mlab_insights_search_console()->sitemaps()` und denselben `refresh`-Lock wie Insights; der vollständige Insights-Bericht wird dabei nicht erneut abgefragt. Die Integration ist gegen den Funktionsvertrag von Insights 1.5.3 getestet. Es sind keine Änderungen am Insights-Plugin erforderlich.

Das Öffnen von SEO-Seiten fragt Google nicht ab. Ein ausdrücklicher Administrator-Klick prüft nur die ausgewählte Sitemap-Liste; Ergebnisse werden lokal gespeichert, wiederholte Prüfungen eine Minute lang begrenzt. Eine laufende Insights-Aktualisierung blockiert die SEO-Prüfung und umgekehrt. Manuell oder im Hintergrund später gestartete Aktualisierungen bleiben eigenständige, bewusste Abrufe.

Die Anzeige unterscheidet erfasst/abgerufen, Verarbeitung, Warnungen, Fehler, keine eingereichte Sitemap und eine abweichende Sitemap-Adresse. Daten älter als 24 Stunden bleiben als veraltet erkennbar. Eine fremde Property, eine geklonte Installation, fehlender Zugriff oder fehlendes Insights führen zu einem neutralen bzw. erklärten Status; das Plugin behauptet damit nicht, dass eine Website nicht bei Google existiert. Der Prüfzeitpunkt wird immer angezeigt, sobald ein Ergebnis vorliegt. Eine erfasste Sitemap beweist keine Indexierung aller Seiten.

Ohne Insights bleiben alle bisherigen SEO-Funktionen erhalten. Der automatische Google-Status steht dann nicht zur Verfügung; Search Console lässt sich weiterhin direkt öffnen. Bestätigungscodes sind optionale Meta-Tags und belegen für sich weder eine aktive API-Verbindung noch eine erfolgreiche Sitemap-Einreichung. Gespeicherte Zugangsdaten werden nicht verändert, ausgelesen oder in SEO kopiert. Der Vergleich berücksichtigt Domain- und URL-Präfix-Properties, Protokoll, Port und Pfadgrenzen. API-Fehlerdetails und Schlüssel gelangen nicht in den SEO-Statuscache.
