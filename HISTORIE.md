# Feuer-Mannschaft Plugin Historie

> Entwickelt von **Walter Färber** · [wdmin.com](https://wdmin.com/)

## Version 2.7.20

- Neues Design im Stil der WordPress-Verwaltung für alle Bereiche: Übersicht, Einstellungen, Import/Export, Datenqualität, Automatisierung, Einsatzbereitschaft und Löschbestätigungen; eigene Stylesheets von über 4.000 auf rund 300 Zeilen reduziert
- Profilbearbeitung kompakt in WordPress-Boxen: Profil, Beschreibung, Dienstgrad/Funktion/Ausbildung, Kontakt, Weitere Einstellungen (eingeklappt), Dienstverlauf; Mitgliedsphase und Jahresprüfung im Veröffentlichen-Kasten; Schritt-Assistent und Live-Vorschau entfernt, alle Felder bleiben erhalten
- Neues Feld „Endjahr“ neben dem Eintrittsjahr; Pflicht, wenn ein Mitglied ausscheidet oder archiviert wird (auch bei Massenaktionen); im Profil und bei ehemaligen Mitgliedern erscheint „Dienstzeit 2010 – 2023“
- Fotogalerie im Profil: Wischen auf dem Smartphone, Pfeiltasten und Bildzähler „Bild 3 von 8“
- Updates kommen von der neuen Adresse auf wdmin.com; Pfade und Ordner des Update-Servers werden in der Verwaltung nicht mehr angezeigt

## Version 2.7.19

- Neue Startseite „Übersicht“ im Mannschaft-Menü: Kennzahlen, Handlungsbedarf, Abteilungen, zuletzt bearbeitete Profile, Aktivitäten und Systemstatus
- Dashboard-Widget „Mannschaft“ auf der WordPress-Startseite
- Import/Export, Datenqualität, Automatisierung und Einsatzbereitschaft sind im sichtbaren Mannschaft-Menü, einheitlich gestaltet, mit Problemfiltern und Seitenumbruch (50 Einträge)
- Datenqualitätsprüfung per SQL statt Einzelabfragen, Ergebnis 12 Stunden zwischengespeichert
- Backup-Erinnerung als Hinweis und in der Wochenmail, wenn länger als 14 Tage kein Backup erstellt wurde
- Rechte zentral als Konstanten; Mannschaft-Redakteure sehen das Menü wieder
- Doppelte Altlasten aus dem Toolkit entfernt, `member-directory.js/.css` werden nicht mehr seitenweit geladen und wurden gelöscht
- Hauptklasse in Traits unter `includes/plugin/` aufgeteilt, ungenutzter Code entfernt
- Übersetzungsgrundlage: Ordner `languages/`, Textdomain wird geladen
- Eigene Tests (`php tests/run.php`), PHPStan-Konfiguration und `tools/check-plugin.ps1`; das Release-Skript führt die Prüfungen vor dem Packen aus
- Deutsche Texte, Dokumentation und Skripte durchgehend mit ä, ö, ü und ß
- Entwicklerangaben „Walter Färber · wdmin.com“ in Dateiköpfen, Admin-Fußzeile, Pluginliste, Übersicht, Widget und Dokumentation
- Lizenz (`LICENSE.md`) auf Deutsch
- Löschbestätigung nach Art. 17 DSGVO: Beim endgültigen Löschen eines Profils werden auch eigene Fotos, interne Nachweise und Verknüpfungen entfernt und das Änderungsprotokoll anonymisiert; neue Seite „Löschbestätigungen“ erstellt daraus ein PDF mit Website, Bereich, Link und den gelöschten Datenkategorien (ohne externe Bibliothek)
- Löschbestätigung: Ist „Unterzeichnet von“ leer, steht im PDF die Person, die das Profil gelöscht hat

## Version 2.7.16

- Admin-Oberflächen vereinheitlicht: verschachtelte Rahmen und Karten entfernt, Gruppen klar durch Überschriften und dezente Trennlinien gegliedert
- Profilbearbeitung, Einstellungsseiten, Listen, Medien und Erweiterungsbereiche verwenden ein konsistentes, responsives WordPress-Admin-Layout
- Bedienelemente und Fokuszustände stärker an die nativen WordPress-Farben angepasst

## Version 2.7.15

- Funktion ist optional: Profile gewöhnlicher Mitglieder ohne zusätzliche Aufgabe können erstellt, veröffentlicht und aus dem Archiv reaktiviert werden
- Die Datenqualitätsübersicht behandelt eine nicht zugewiesene Funktion nicht mehr als fehlende Pflichtangabe

## Version 2.7.14

- Der Profil-Editor zeigt alle Bereiche auf einer Seite statt in einem versteckten Fünf-Schritte-Assistenten
- Eine kurze Anleitung und direkte Bereichslinks erklären die Reihenfolge und führen zu den Speicheraktionen
- Pflichtangaben sind sichtbar markiert; die Kategorie muss bewusst ausgewählt werden
- Das bestehende Status- und Freigabeverfahren bleibt mit der vereinfachten Bearbeitungsoberfläche verbunden

## Version 2.7.13

- Veröffentlichungsstatus und Mitgliedsphase konkurrieren nicht mehr: `Entwurf → Aktiv → Entwurf` bleibt in beiden Richtungen stabil
- Die Bearbeitungsseite zeigt den aktuellen Profilstatus und alle fehlenden Pflichtangaben direkt im Freigabebereich
- Status, Dokumente, Organisationsstruktur, Sichtbarkeit, Bilder und SEO verwenden ein einheitliches responsives Kartendesign mit verständlichen Beschriftungen
- Das Open-Graph-Bild wird über die Mediathek statt über eine technische Anhang-ID gewählt
- Die Kategoriebeschreibung stellt klar, dass Profile im eigenen Inhaltstyp „Mannschaft“ gespeichert werden

## Version 2.7.12

- Status, Lebenszyklusphase und Archivdatum bleiben bei Wechseln zwischen Entwurf, Archiv und Aktiv synchron
- Fehlgeschlagene Statuswechsel behalten den bisherigen Zustand; unvollständige Profile führen zur Bearbeitungsseite mit einer Liste der fehlenden Pflichtangaben
- Austritt in Bearbeitung setzt ein Profil nur dann auf diese Phase, wenn es veröffentlicht ist

## Version 2.7.11

- Neue Funktions-Shortcodes für einzelne Amtsträger sowie Hauptverantwortliche mit optionaler Stellvertretung
- Fehlt die Hauptfunktion, erscheint automatisch nur das aktive Stellvertreterprofil
- Amtsträgerkarten nutzen dieselbe Listenvorlage und Gestaltung wie die Mannschaftsübersicht

## Version 2.7.10

- Der Seitentitel im Browser übernimmt nun ebenfalls das eingestellte Namensformat der Mitgliederprofile
- Der Website-Titelzusatz bleibt dabei erhalten

## Version 2.7.9

- Wiederholte vertikale Abstände um Profilkarten-Shortcodes entfernt, ohne Kartengröße oder Kartenabstand zu verändern
- Redundante und sich überschreibende Grid-Regeln aus dem responsiven Stylesheet entfernt; doppelte Vorschau-Regeln im Admin-CSS bereinigt

## Version 2.7.8

- Neues `design="card"` für Profilkarten-Shortcodes: verwendet dieselbe Listenvorlage, Kartengröße und globale Anzeigeeinstellungen wie die Mannschaftsübersicht
- Individuelle Shortcode-Größen und Bildoptionen werden in diesem Modus ignoriert

## Version 2.7.7

- Automatische Breitenreduzierung für einspaltige Profilkarten entfernt; die Kartenbreite bleibt unverändert, sofern kein `width` gesetzt ist
- Kurzcode-Bilder füllen den vorhandenen Bildrahmen standardmäßig aus; eine notwendige Beschneidung erfolgt bei oben ausgerichtetem Bild unten
- Eigenständige Größen- und Layoutänderungen im Kontaktbereich zurückgenommen

## Version 2.7.6

- Kontaktbereich Minifeuerwehr als kompaktes Raster mit zwei horizontalen Ansprechpartnerkarten gestaltet
- Profil- und „Weitere Mitglieder“-Fotos oben ausgerichtet, damit ein nötiger Zuschnitt unten erfolgt

## Version 2.7.5

- Schaltfläche „Zurück zur Übersicht“ wird zusammen mit der Profilnavigation deaktiviert
- Kartenfotos behalten die Oberkante; bei abweichendem Seitenverhältnis liegt ein nötiger Zuschnitt unten

## Version 2.7.4

- Kartenbilder an der Oberkante ausgerichtet, damit bei abweichendem Bildformat nur der untere Bildbereich beschnitten wird

## Version 2.7.3

- Mannschaftskarten verwenden wieder das einstellbare Porträtformat statt quadratischer Bildflächen
- Einspaltige Profilkarten mit Bildhöhe passen ihre Breite an das konfigurierte Bildformat an, wenn keine Kartenbreite angegeben ist
- Eine ausdrücklich gesetzte Kartenbreite bleibt maßgeblich

## Version 2.7.2

- Profilkarten zeigen bei expliziter Bildhöhe standardmäßig das vollständige Foto; `image_fit="cover"` kann den Zuschnitt gezielt aktivieren
- Mannschaftsübersicht zeigt vollständige Porträts statt automatisch zugeschnittener Bildausschnitte
- Shortcode-Karten um Zusatztext, Sichtbarkeit von Name, Dienstgrad, Funktion und Position sowie feste Kartenbreite ergänzt
- Namensformat der Profileinstellung wird auch im Seitentitel des einzelnen Profils verwendet
- Mitglieder-ID als eigene Spalte in der administrativen Teilnehmerliste ergänzt

## Version 2.7.1

- Navigation „Vorheriges / Nächstes Mitglied“ über die allgemeinen Profileinstellungen ein- und ausschaltbar
- Profilnavigation standardmäßig deaktiviert; Slider-Steuerung der Fotogalerie bleibt davon unberührt

## Version 2.7.0

- Mitgliederprozess um Aufnahme, aktive Phase, Austritt und Archivierung mit Archivdatum ergänzt
- Interne Qualifikationsnachweise können Profile zugeordnet und geschützt heruntergeladen werden
- Geschützte Nachweise sind bei Sicherung und Wiederherstellung als eigener Datenbereich auswählbar
- Einsatzbereitschaft zeigt Dienstgrad, Funktion, Qualifikationen, Fristen, Prüfstatus und Archivdatum
- Änderungen an Profilfeldern, Kategorien und Status werden im vorhandenen Audit-Log erfasst
- Direkter Übergang zur kontrollierten Feuer-Einsatzberichte-Verknüpfung im Profil ergänzt
- Unbefristete Lehrgänge bleiben ohne Ablaufdatum gültig; bestehende Fristen- und Prüfungsreminder weiterverwendet

## Version 2.6.13

- Sichtbarkeit von Vor- und Nachnamen in Profilen, Verzeichnis, QR-Code, Druckansicht, vCard und Metadaten serverseitig respektiert
- Archivprofile im öffentlichen Verzeichnis nur für berechtigte Benutzer zugänglich gemacht
- REST-Verzeichnis auf 5.000 Datensätze begrenzt und unnötiges Laden von Objekten reduziert
- Standardstatus im Mitgliederverzeichnis-Shortcode wird jetzt auf Filter und Ausgabe angewendet
- Frontend-CSS erhält eine dateibasierte Cache-Version für sichtbare Designkorrekturen
- Update-Metadaten und Release-Pakete auf eine einheitliche Version gebracht

## Version 2.6.12

- Vorhandene Shortcodes ohne Größenattribute geben wieder die bisherige Profil- und Vorlagenstruktur aus
- Einzelprofil-Kurzcode verwendet den kompakten Aufbau nur bei ausdrücklich gesetzter Größe
- Profilkarten verwenden ohne Größenattribute wieder die Standardvorlage aus den Plugin-Einstellungen

## Version 2.6.11

- Partielle Namensangaben in Profil-Shortcodes wieder unterstützt, sofern genau ein Profil passt
- Mehrdeutige Teilnamen führen nicht mehr zur Anzeige eines zufälligen Profils

## Version 2.6.10

- Explizite Profil-Auswahl per ID, Slug oder Name zeigt keine fremde Profilkarte mehr, wenn der angegebene Wert nicht gefunden wird
- Namenssuche verwendet exakte Treffer statt eines mehrdeutigen Teiltreffers

## Version 2.6.9

- Shortcode-Karten verwenden unabhängig von den globalen Archiveinstellungen standardmäßig ein kompaktes Kartenraster
- Größe, Spaltenzahl und Bildhöhe für Profilkarten direkt im Shortcode steuerbar gemacht
- Einzelprofil-Shortcodes mit kompakter Standardvorlage und anpassbarer Bildhöhe ergänzt

## Version 2.6.8

- Profilkarten per Shortcode mit Größe, Spaltenzahl und Bildhöhe konfigurierbar gemacht
- Einzelne Profil-Shortcodes standardmäßig in kompakter Vorlage ausgegeben; vollständige Vorlagen bleiben auswählbar
- Beispiele und Hinweise zu den Shortcode-Attributen ergänzt

## Version 2.6.7

- Vertikale Abstände oberhalb der weißen Mannschafts- und Profilflächen reduziert
- Überschrift und Einleitung der Mannschaftsübersicht linksbündig an der ersten Kartenkante ausgerichtet
- Bereich „Weitere Mitglieder“ auf dieselbe Innenbreite wie das Profil begrenzt

## Version 2.6.6

- Weiße Hauptfläche von Mannschaft und Profil auf die volle verfügbare Seitenbreite erweitert
- Maximale Anzahl empfohlener Mitglieder auf drei begrenzt
- CSS-Version aktualisiert, damit Browser die korrigierte Flächenbreite sofort laden

## Version 2.6.5

- Profilgestaltung mit begrenzter Bildhöhe und ruhigerer Typografie an das Seitendesign angepasst
- Korrekte CSS-Versionierung ergänzt, damit Browser die neuen Profileinstellungen laden
- Bildfokus aus den Profileinstellungen für Karten und Profilbilder beibehalten
- Empfehlungen „Weitere Mitglieder“ außerhalb der Profilfläche als kleine horizontale Karten gestaltet
- Mannschaftsübersicht mit exakt drei Karten pro Reihe und der vereinbarten weißen Außenfläche dargestellt

## Version 2.6.4

- Mannschafts- und Profilflächen mit seitlichem Abstand und runden Ecken an das Einsatzlayout angeglichen
- Mannschaftsübersicht auf eine schmalere Inhaltsbreite mit drei Karten pro Reihe begrenzt
- Leichtes Kartenlayout auch für empfohlene Mitglieder in Profilen übernommen
- Bereich „Weitere Mitglieder“ außerhalb der weißen Profilfläche platziert
- Bildausschnitt-Einstellungen für Kartenbilder wieder wirksam gemacht
- Empfehlungen als kompakte Karten mit kleinen Vorschaubildern umgesetzt

## Version 2.6.3

- Mannschafts- und Profilinhalte in das Hauptlandmark `main#main-content` eingebettet
- Weißer Hintergrund der Hauptinhalte über die volle Seitenbreite umgesetzt
- Teilnehmerbilder auf feste Kartenflächen begrenzt, damit Namen und Funktionen sichtbar bleiben
- Teilnehmerkarten in ein unabhängiges vier-spaltiges Raster mit responsiven Breakpoints überführt

## Version 2.6.2

- Mannschaftsübersicht auf eine schmalere weiße Fläche mit abgerundeten Ecken umgestellt
- Teilnehmerkarten verkleinert und Namen, Dienstgrad sowie Funktion klarer lesbar gestaltet
- Einheitliche weiße Profilfläche für alle Profilvorlagen ergänzt

## Version 2.6.1

- Qualifikationen ohne Ablaufdatum können als unbefristet gespeichert werden

## Version 2.6.0

- Veröffentlichungen verhindern, solange Name, Dienstgrad, Funktion, Kategorie oder Foto fehlen; fehlende Angaben werden angezeigt
- Jährliche Prüfung von Profildaten mit direkter Bestätigung im Profil ergänzt
- Befristete Qualifikationen mit Ablaufdatum und wöchentlicher Erinnerung ergänzt
- Neue Entwürfe können zur Prüfung gemeldet werden; anstehendes Dienstende löst eine Archivierungs-Erinnerung aus
- Wöchentliche Zusammenfassung der Profiländerungen ergänzt
- Dienstgrad, Funktion und Qualifikationen im Profilschritt 3 als getrennte Vollbreitenbereiche dargestellt

## Version 2.5.3

- Profil-URL wird beim Eingeben von Vor- und Nachname automatisch erzeugt und bleibt manuell anpassbar
- Anzeigeformat für Teilnehmernamen wählbar: vollständiger Name oder Vorname als Initial
- Vollständiger Name bleibt als Titel und in den Profildaten gespeichert, damit Integrationen die Originaldaten erhalten

## Version 2.5.2

- Profil-URL-Feld an die Breite der Namensfelder angepasst
- Versteckte Schritte und Speicheraktion im Assistenten bleiben dank CSS sicher ausgeblendet

## Version 2.5.1

- Schrittweise Profilerstellung gegen veraltete Admin-Skripte abgesichert; JavaScript wird auch bei später Ausführung initialisiert
- Doppelten WordPress-Haupteditor entfernt; die Profilbeschreibung bleibt im geführten Formular bearbeitbar
- Nicht benötigte Theme-Einstellungen aus dem Profilformular entfernt und Zusatzbereiche standardmäßig eingeklappt
- Admin-CSS und JavaScript erhalten dateibasierte Cache-Versionen

## Version 2.5.0

- Profilerstellung als geführten Fünf-Schritte-Ablauf mit Foto, Stammdaten, Beschreibung, Qualifikationen und Zuordnung gestaltet
- Mediathek mit verknüpften Teilnehmerfotos ergänzt; ein Klick öffnet die Bearbeitung des zugehörigen Profils
- Leichtere Porträtkarten ohne standardmäßige Abdunklung und Farbverlauf eingeführt
- Alte Standard-Karteneinstellungen einmalig angepasst; individuelle Einstellungen bleiben erhalten
- Teilnehmerliste mit kompakteren Spalten und Zeilen überarbeitet
- Kategorienauswahl in den Einstellungen einklappbar gemacht
- Profilbeschreibung direkt nach den Stammdaten im Profilformular platziert; Formatierungsleiste bleibt verfügbar

## Version 2.4.25

- Profilbeschreibung mit eigenständiger WordPress-Formatierungsleiste und Link-Werkzeugen ausgestattet
- Editor aus der verschiebbaren Profil-Metabox in den stabilen Formularbereich verlegt
- Profilfelder in aufklappbare Bereiche gruppiert und die Darstellung vereinfacht

## Version 2.4.24

- Icons für Einstellungsbereiche und Profilbearbeitung ergänzt
- Speichernachrichten für erfolgreiche Einstellungsänderungen und Plugin-Fehler sichtbar gemacht
- Editorfelder und Methoden auf doppelte Einträge geprüft
- UTF-8-Verarbeitung im Release-Skript korrigiert, damit Umlaute im Update-Manifest erhalten bleiben

## Version 2.4.23

- Vollständige WordPress-Formatierungsleiste und HTML-Ansicht für die Profilbeschreibung aktiviert

## Version 2.4.22

- Doppelten WordPress-Editor aus der Profilbearbeitung entfernt; Profilbeschreibung bleibt im Profilformular

## Version 2.4.21

- Leere Bereiche in der Auswahl von Dienstgrad, Funktion und Qualifikationen entfernt
- Deutsche Beschriftungen und Statushinweise in der Profilmaske korrigiert

## Version 2.4.20

- Auswahlfelder für Dienstgrad, Funktionen und Qualifikationen in Profilen mit eigenständigen, konfliktfreien Schaltern neu gestaltet
- Lesbare Umbrüche für lange Bezeichnungen und Links ergänzt

## Version 2.4.19

- Foto-Farbverlauf und Abdunklung lassen sich unabhängig voneinander aktivieren
- Die Stärke-Einstellung beeinflusst ausschließlich die Fotoabdunklung
- Vorschau in den Einstellungen zeigt beide Effekte getrennt

## Version 2.4.18

- Fotoverlauf und Abdunklung auf Mannschaftskarten mit einer eigenen Option vollständig deaktivierbar
- Alle Kartenstile verwenden die einheitliche Einstellung für die Stärke des Fotoeffekts

## Version 2.4.17

- Cache-Invalidierung für visuelle Einstellungen nach dem Speichern ausgeführt, damit neu erzeugte Listen aktuelle Kartenlayouts zeigen

## Version 2.4.16

- Ersatzwerte für Funktion und Dienstgrad können jetzt aus jeder Kategorie gewählt werden
- Entfernte Einträge können ohne Ersatz aus den betroffenen Profilen gelöscht werden

## Version 2.4.15

- Formular für neue Mannschaftsprofile in klare Bereiche mit nummerierter Reihenfolge gegliedert
- WordPress-Editor für Profiltexte direkt in die Profildaten integriert und kompakter eingestellt
- Dienstgrad, Funktionen und Ausbildungen in einer übersichtlichen Zweispaltenauswahl angeordnet
- Kontakt-, Archiv- und selten genutzte Sichtbarkeits-/SEO-Einstellungen eingeklappt
- Automatisch erzeugten internen Titel aus der Eingabemaske entfernt

## Version 2.4.14

- Einstellungsseite mit einheitlichem Kopfbereich, Statusanzeige und kontextbezogener Hilfe für alle Reiter neu strukturiert
- Arbeitsbereich und Seitenleiste responsiv angeordnet; Speichern-Aktion im WordPress-Stil hervorgehoben
- Cockpit-Metriken aus dem Einstellungsaufruf entfernt, um die Oberfläche zu entlasten und unnötige Profilabfragen zu vermeiden
- Erwähnungen in die gemeinsame Abschnittsstruktur aufgenommen

## Version 2.4.13

- PHP-Warnung, versehentlich als Profil-Slug gespeicherte Werte werden beim Speichern erkannt und anhand des Profilnamens repariert
- Der bisherige fehlerhafte Permalink wird für eine Weiterleitung gespeichert

## Version 2.4.12

- Profil-URL-Feld in der Mitgliederbearbeitung mit dem Slug aus dem Profil-Kontext versorgt; PHP-Warnung durch fehlendes `$post` entfernt
- Formulartabellen, Archivaktionen, Protokollfilter und Diagnoseansichten über alle Einstellungsseiten hinweg vereinheitlicht und responsiv gestaltet
- Überflüssige Cockpit-Zusammenfassung aus allen Einstellungsreitern entfernt

## Version 2.4.11

- Einstellungsseite von der langen Tabellenansicht in kompakte, klar gruppierte Bereiche umgebaut
- Dashboard-Zusammenfassung aus den Einstellungen entfernt, damit die Optionen direkt sichtbar sind
- Live-Vorschauen für Karten und Profile neben den zugehörigen Einstellungen platziert
- Kurzcode-Hilfe eingeklappt und Kategorienauswahl begrenzt, um unnötiges Scrollen zu reduzieren

## Version 2.4.10

- Kartenformat, Kartenstil, Ecken, Namensgröße und Sichtbarkeit der Kartenfelder werden direkt am Listenblock angewendet
- Profilbildhöhe greift jetzt auch im Standardprofil und in dessen Galerie-Slider
- Einstellungsseite für Listen- und Profilgestaltung mit gruppierten Optionen und Live-Vorschau überarbeitet
- Bildabdunklung und Textposition als Einstellungen für Fotokarten klar gekennzeichnet

## Version 2.4.9

- Kartenstile und Textoptionen werden direkt am Listenbereich ausgegeben und funktionieren damit auch ohne Theme-Body-Klassen
- Kartenbild-Breite und -Höhe steuern jetzt das tatsächlich verwendete Profilbild

## Version 2.4.8

- `Team Raster` als Standardvorlage für Teilnehmerlisten festgelegt
- bestehende Standardvorlagen bei der Aktualisierung einmalig auf `Team Raster` umgestellt
- Frontend- und Shortcode-Seiten nach der Umstellung aus Plugin-Caches entfernt

## Version 2.4.7

- drei auswählbare Kartenstile ergänzt: helle Porträt-Karte, kompakte Horizontal-Karte und Editorial-Karte
- neue Kartenstile ohne dunklen Fotogradienten, mit leichter Typografie und farbigen Bildern gestaltet
- russische Beschriftungen in Profilbearbeitung, Verzeichnis und Medienfunktionen durch deutsche Texte ersetzt
- Projektseite und Dokumentation auf den aktuellen Funktionsstand gebracht

## Version 2.4.6

- separates Profilfeld für Lehrgänge ergänzt
- Lehrgänge werden im öffentlichen Profil als Teil der Ausbildung ausgegeben
- Lehrgänge werden in Datensicherungen mit exportiert und wiederhergestellt

## Version 2.4.5

- Teilnehmerprofil in das Seitenraster und die Typografie des Website-Themes integriert
- doppelte Namensüberschrift im Profilbereich entfernt
- luftigere Bild- und Datenanordnung mit responsiver Darstellung

## Version 2.4.4

- Teilnehmerprofile an die dunkle und rote Gestaltung der Feuerwehr-Website angepasst
- Profilfoto, Funktion, Zuweisungen und Navigation als responsive Profilansicht gestaltet

## Version 2.4.3

- Frontend-Styles und Skripte werden auch im öffentlichen Archiv des Mitglieds-Post-Type geladen
- Frontend-Shortcodes für Mitglieder und Teamübersichten lösen das Laden der benötigten Assets aus
- Profil-Link „Zurück zur Übersicht“ führt zum Archiv der Mannschaft

## Version 2.4.2

- öffentliche Projektseite `index.php` vollständig auf die aktuelle CPT-Architektur und den Funktionsstand aktualisiert
- neue responsive Produktdarstellung mit Idee, Architekturfluss, Funktionskarten, Datenschutz, Shortcodes und Release-Historie
- Versions-, Kompatibilitäts-, Template-, Download- und Prüfsummendaten werden weiterhin automatisch aus den Projektdateien gelesen
- barrierearme Fokuszustände, semantische Bereiche, ausreichende Kontraste und reduzierte Animation berücksichtigt
- `index.php` wird nun in Git verwaltet und in Release-ZIP sowie Versions-Snapshot ausgeliefert

## Version 2.4.1

- zu langen Archivstatus durch den WordPress-kompatiblen Schlüssel `feuer_archived` ersetzt
- automatische Migration bereits abgeschnittener Archivstatus-Werte sowie Kompatibilität mit alten Backups und CSV-Dateien
- CSV-Validierung für Status, Eintrittsjahr, Bild-URL, Publikations-IDs und mehrdeutige Bestandsprofile gehärtet
- Import-Rollback entfernt nun auch neu angelegte Bildanhänge vollständig
- Beziehungsexport erkennt sowohl als Integer als auch als String serialisierte Profil-IDs
- zyklische Organigramm-Beziehungen werden beim Speichern verhindert und bei Altdaten sicher aufgelöst
- Feldsichtbarkeit in REST-Filtern, Filteroptionen, Profilbildern und SEO-Ausgabe geschlossen
- WebP-/AVIF-Varianten werden tatsächlich per `picture` ausgeliefert und beim Löschen oder Deinstallieren bereinigt
- Ergebnisanzeige der Bildverarbeitung und responsive Admin-Karten korrigiert
- Uninstall entfernt neue Optionen, Cron-Hook und hinzugefügte Rollenrechte vollständig
- PHP-, JavaScript-, Callback-, Versions- und Release-Prüfungen ohne Fehler

## Version 2.4.0

- alle 15 Ausbau-Module in einer produktiven, modularen Laufzeitschicht zusammengeführt
- Publikationsbeziehungen mit Mehrfachauswahl, Suche, Sortierung und gezieltem Ausblenden einzelner Rückverweise
- Organisationsrollen, Vorgesetzte, manuelle Reihenfolge und Bootstrap-kompatibles Organigramm
- vollständiges Filterverzeichnis mit REST-Ausgabe, Seitennavigation und teilbarem URL-Zustand
- QR-Erzeugung vollständig lokal; vCard und Druckansicht respektieren die Feldsichtbarkeit
- Sichtbarkeit für Profiltext, Kontaktdaten, Galerie, Dienstverlauf und Erwähnungen serverseitig erzwungen
- CSV-Vorschau mit Mapping, Dry Run, Duplikatkontrolle, Bildimport und Rücknahme inklusive Beziehungen
- ZIP-Export mit CSV, Beziehungsdatei, Manifest und Profilbildern
- Datenqualitätsbericht für Fotos, Metadaten, Taxonomien, Dateien, URLs, Dubletten und defekte Beziehungen
- getrennte Karten- und Profilbilder, Medienauswahl, Fokuspunkt, Historie sowie WebP/AVIF bei Serverunterstützung
- Canonical, Open Graph, Person-JSON-LD, Sitemap-/Archivschutz und SEO-Plugin-Konflikterkennung
- Opt-in-Berichte, Erinnerungen, Dienstjubiläen, Backups und Statusbenachrichtigungen
- PHP-Syntax aller 65 Laufzeitdateien und JavaScript-Syntax der produktiven Assets geprüft

## Erweiterung 2.3.83

- tägliche Integritätsprüfung verknüpfter Profile
- optionale Fehler-E-Mails und Wochenberichte
- optionale wöchentliche Sicherung mit bestehendem Backup-Manager
- Automationsseite mit Status, Empfänger und Opt-in-Schaltern
- geplante Aufgaben werden bei Deaktivierung sauber entfernt

## Erweiterung 2.3.82

- editierbare SEO-Titel und Meta-Beschreibungen pro Profil
- eindeutige Canonical-URL ohne doppeltes WordPress-Tag
- Open Graph sowie JSON-LD vom Typ `Person`
- Noindex für archivierte/gesperrte Profile und Breadcrumb-Shortcode

## Erweiterung 2.3.81

- Fokuspunkt X/Y pro Profil für kontrollierte Kartenausschnitte
- Fokus wird als `object-position` auf WordPress-Bilder übertragen
- geschützte Stapel-Neuerzeugung der WordPress-Bildgrößen
- bestehende sichere Medienbereinigung bleibt getrennt und rückverfolgbar

## Erweiterung 2.3.80

- zentrales Dashboard für Datenqualität
- Vollständigkeitsscore für Foto, Dienstgrad, Funktion und Abteilung
- problematische Profile werden zuerst angezeigt und direkt verlinkt
- aktive, archivierte und unveröffentlichte Datensätze werden geprüft

## Erweiterung 2.3.79

- UTF-8-CSV-Export für aktive, archivierte und unveröffentlichte Profile
- Dry Run mit Spaltenprüfung und Limit von 2.000 Datensätzen
- Update per ID oder URL-Slug, Taxonomie-Zuordnung und sichere Bereinigung
- Rücknahme des letzten Imports innerhalb von 24 Stunden

## Erweiterung 2.3.78

- Sichtbarkeit für E-Mail, Telefon und Dienstverlauf pro Profil
- Stufen öffentlich, angemeldete Benutzer, intern und verborgen
- zentrale Filter-Schnittstelle für eigene Felder und Erweiterungen

## Erweiterung 2.3.77

- neue Rolle `Mannschaft-Redakteur`
- getrennte Berechtigungen für Profile, Erwähnungen, interne Felder und endgültiges Löschen
- Administratoren erhalten die neuen Capabilities idempotent beim Start

## Erweiterung 2.3.76

- Profil-QR-Code `[feuer_member_qr]`
- nonce-geschützter vCard-Download und Druckansicht
- gemeinsame Aktionsleiste `[feuer_member_actions]`
- Kontaktdaten werden ausschließlich aus veröffentlichten Profilen erzeugt

## Erweiterung 2.3.75

- neues filterbares Verzeichnis `[feuer_member_directory]`
- Suche nach Name, Dienstgrad und Funktion
- Filter nach Abteilung und Fachgebiet sowie Sortierung
- Filterzustand wird in der URL gespeichert und ist teilbar
- zugängliche Ergebnisanzahl, Leerzustand und Bootstrap-kompatible Karten

## Erweiterung 2.3.74

- Kurzformen `[feuer_member]` und `[feuer_members]`
- Filter nach Kategorie, Abteilung, Gruppe, Spezialisierung und aktueller Erwähnung
- neue Blöcke für Listen, Organigramm, Dienstverlauf und ehemalige Mitglieder

## Erweiterung 2.3.73

- visueller Karten-Konfigurator mit Live-Vorschau
- Presets Klassisch, Minimal, Dunkel und Offiziell
- Regler für Overlay, Radius, Namensgröße und Textposition
- Dienstgrad und Funktion lassen sich separat ein- oder ausblenden

## Erweiterung 2.3.72

Die Archivierung bewahrt ausgeschiedene Mitglieder als historischen Bestand.

Geändert:

- Archivgrund und Dienstende direkt im Profil
- datensparsame Archivkarten ohne Kontaktangaben
- Shortcode `[feuer_archived_members]` für eine Seite ehemaliger Mitglieder
- bestehende Erwähnungen bleiben beim Archivieren erhalten
- Wiederaktivierung nutzt weiterhin denselben Profil-Datensatz und dieselbe ID
- Archivdaten sind Bestandteil der Sicherung und Wiederherstellung

## Erweiterung 2.3.71

Teilnehmerprofile besitzen jetzt einen strukturierten Dienstverlauf.

Geändert:

- wiederholbare Ereignisse mit Datum, Typ, Titel und Beschreibung
- Ereignistypen für Eintritt, Dienstgrad, Funktion, Abteilung, Qualifikation,
  Auszeichnung, Jubiläum und Austritt
- automatische chronologische Darstellung in allen Profilvorlagen
- Shortcode `[feuer_service_history id="123"]`
- Dienstverlauf wird in Sicherungen exportiert und wiederhergestellt

## Erweiterung 2.3.70

Profile können strukturiert in Abteilungen, Gruppen und Spezialisierungen
eingeordnet werden.

Geändert:

- neue hierarchische Taxonomien für Abteilungen und Gruppen
- neue Taxonomie für Spezialisierungen
- REST- und Block-Editor-Unterstützung für alle drei Taxonomien
- neuer Shortcode `[feuer_org_chart]` für eine responsive Organisationsansicht

## Erweiterung 2.3.69

Die Verknüpfung zwischen Teilnehmerprofilen und redaktionellen Inhalten wurde
für den Block-Editor erweitert.

Geändert:

- dynamischer Gutenberg-Block `Teilnehmer der Mannschaft`
- dynamischer Gutenberg-Block `Teilnehmer des Beitrags`
- dynamischer Gutenberg-Block `Beiträge des Teilnehmers`
- neue Shortcodes `[feuer_member_posts]` und `[feuer_mannschaft_mentioned_members]`
- einstellbare Anzahl der verknüpften Beiträge
- Plugin-Mindestversion WordPress 7.1, getestet mit WordPress 7.1.3

## Erweiterung 2.3.66

Die Mannschaftskarten und die editierbare HTML-Variante wurden auf Bootstrap
ausgerichtet.

Geändert:

- die dynamischen Karten verwenden Bootstrap-Klassen für Grid, Card, Overlay und Flex-Layout
- `snippets/member-cards-bootstrap.html` liefert eine gleich gestaltete HTML-Einlage für WordPress-Custom-HTML-Blöcke
- `snippets/README.md` beschreibt die schnellen, pro Karte notwendigen Anpassungen

## Erweiterung 2.3.65

Die Mannschaftskarten wurden als bildbasierte Profilkacheln überarbeitet.

Geändert:

- Name, Dienstgrad und Funktion liegen nun als kontraststarke Textebene auf dem Foto
- Bildkarten erhalten einen dezenten Zoom- und Kontrasteffekt bei Hover oder Tastaturfokus
- Mobilansicht und `prefers-reduced-motion` sind berücksichtigt
- Graustufen-Karten nutzen die neue Struktur und behalten ihren Farbeffekt beim Fokus

## Erweiterung 2.3.64

Der Kompatibilitätsstand wurde für aktuelle WordPress-Installationen
vereinheitlicht.

Geändert:

- PHP `8.1` ist jetzt die verbindliche Mindestversion im Plugin-Bootstrap,
  im Update-Manifest und im Updater-Fallback
- der Plugin-Header deklariert WordPress `6.0` als Mindestversion
- das Update-Manifest ist für WordPress `7.0` als getestet gekennzeichnet

## Erweiterung 2.3.62

Für Version 2.3.62 wurde die öffentliche Plugin-Startseite
inhaltlich professionalisiert.

Geändert:

- `index.php` beschreibt das Plugin jetzt als Produkt für
  Freiwillige Feuerwehren statt technische Projektmetriken anzuzeigen
- Angaben zu Codeumfang, Zeilen und Zeichen wurden vollständig
  entfernt
- die Seite präsentiert jetzt Funktionen, Vorteile, Einsatzrahmen in
  Deutschland, Autor und Update-Betrieb über `wdmin.com`

## Erweiterung 2.3.61

Für Version 2.3.61 wurde der eingeklappte Administrator-Hinweis
optisch weiter reduziert.

Geändert:

- der geschlossene Hinweis zeigt jetzt nur noch eine schmale Kopfzeile
  mit kleinem Indikator
- die auffällige Farbmarkierung erscheint erst nach dem Öffnen des
  internen Bereichs
- dadurch wirkt der versteckte Administrator-Hinweis deutlich
  unauffälliger in Admin und Frontend

## Erweiterung 2.3.60

Für Version 2.3.60 wurde der Administrator-Hinweis diskreter
dargestellt.

Geändert:

- das interne Administrator-Feld ist in der Profilbearbeitung jetzt
  standardmäßig eingeklappt
- auch im Frontend wird der Administrator-Hinweis erst nach dem Öffnen
  eines ausklappbaren Bereichs sichtbar
- die Notiz bleibt damit bei offenen Profilseiten besser vor direkten
  Blicken geschützt

## Erweiterung 2.3.59

Für Version 2.3.59 wurden mehrere Fehler aus dem technischen Audit
behoben.

Geändert:

- Backup-Restores schreiben Plugin-Einstellungen jetzt erst nach einem
  vollständig erfolgreichen Wiederherstellungsdurchlauf zurück
- Galerie-Metadaten werden beim Restore nicht mehr vorab mit alten
  Attachment-IDs eingespielt und können dadurch keine defekten
  Bildreferenzen hinterlassen
- wiederhergestellte Einstellungen werden vor dem Speichern normalisiert
  und validiert
- Fehler bei `wp_update_post()` werden in der Profilbearbeitung jetzt als
  Admin-Hinweis ausgegeben und zusätzlich im Plugin-Log festgehalten

## Erweiterung 2.3.58

Für Version 2.3.58 wurde ein internes Administrator-Feld für
Mitgliederprofile ergänzt.

Geändert:

- jedes Profil besitzt jetzt einen separaten `Administrator-Hinweis`
  als internes Textfeld
- das Feld ist im Bearbeitungsformular nur für Administratoren sichtbar
  und farblich hervorgehoben
- im Frontend wird der Hinweis ebenfalls nur Administratoren angezeigt
  und klar als interner Bereich markiert
- Speicherung, Log-Ausgabe und bestehende Backups bleiben mit dem neuen
  Meta-Feld kompatibel

## Erweiterung 2.3.57

Für Version 2.3.57 wurde die Reihenfolgeverwaltung in den
Standardfeldern erweitert.

Geändert:

- vorhandene Einträge in `Dienstgrad`, `Funktion` und `Ausbildung`
  können im Bereich `Standardfelder` jetzt direkt per `Hoch` und
  `Runter` verschoben werden
- die Reihenfolge wird vor dem Speichern sauber neu indexiert und bleibt
  dadurch in Profilen und Frontend-Ausgaben erhalten
- dieselbe Bedienlogik steht auch für Listen in Zusatzfeldern zur
  Verfügung

## Erweiterung 2.3.56

Für Version 2.3.56 wurde die sichtbare Bezeichnung in der
WordPress-Pluginliste korrigiert.

Geändert:

- der Plugin-Header zeigt in der Plugin-Übersicht wieder
  `Feuer-Mannschaft`
- die Update-Metadaten verwenden ebenfalls wieder den vollständigen
  Plugin-Namen
- das linke Admin-Menü und die Plugin-Seiten bleiben weiterhin bei der
  verkürzten Bezeichnung `Mannschaft`

## Erweiterung 2.3.55

Für Version 2.3.55 wurde ein Fehler in der Mitglieder-Ankete für die
Kontaktfelder behoben.

Geändert:

- aktivierte `Kontaktfelder` aus den Einstellungen erscheinen wieder korrekt
  im Bearbeitungsformular eines Mitglieds
- die Formularlogik liest die gespeicherte Kontaktfeld-Konfiguration jetzt
  wieder aus den Plugin-Einstellungen statt aus einem leeren Standardwert
- `Email`, `Instagram`, `Facebook`, `WhatsApp`, `Telegram` und `Link`
  können damit wieder direkt pro Profil gepflegt werden

## Erweiterung 2.3.54

Für Version 2.3.54 wurde die sichtbare Bezeichnung des Plugins im
WordPress-Adminbereich auf `Mannschaft` verkürzt.

Geändert:

- Menüeintrag, Unterseiten und Einstellungsseite zeigen jetzt `Mannschaft`
  statt `Feuer-Mannschaft`
- Meta-Boxen, Hinweise und Update-Meldungen im Admin wurden auf den neuen
  Namen umgestellt
- die Plugin-Anzeige in der WordPress-Pluginliste und in der
  Update-Metadatenansicht verwendet jetzt ebenfalls `Mannschaft`
- technische Slugs, Dateinamen, Update-Pfade und die Plugin-Ordnerstruktur
  bleiben unverändert

## Erweiterung 2.3.53

Für Version 2.3.53 wurden optionale Kontaktfelder für Mitgliederprofile
ergänzt.

Geändert:

- neue aktivierbare Kontaktfelder in `Listenfelder`: Email, Instagram,
  Facebook, WhatsApp, Telegram und ein freier Link mit Button-Name
- die Kontaktfelder erscheinen nur dann in der Profilbearbeitung, wenn sie in
  den Einstellungen aktiviert wurden
- Eingaben werden formatspezifisch validiert und bereits gespeicherte Werte
  bleiben auch dann erhalten, wenn ein Kontaktfeld später in den Einstellungen
  vorübergehend deaktiviert wird
- im Frontend werden Kontaktangaben in allen Profilvorlagen als eigene Buttons
  statt als einfache Textlinks ausgegeben
- die neuen Kontaktfeld-Einstellungen und Profilwerte sind in Logging sowie
  Backup- und Restore-Ablauf kompatibel

## Erweiterung 2.3.52

Für Version 2.3.52 wurde die Galerie-Navigation nochmals reduziert.

Geändert:

- die runde Umrandung und der Hintergrund der Galerie-Pfeile wurden entfernt
- sichtbar bleiben nur die Pfeile selbst, die weiterhin eine ausreichend
  große Klickfläche behalten
- Hover- und Fokuszustand arbeiten jetzt nur noch über Farbe und leichte
  Vergrößerung statt über Button-Hintergründe

## Erweiterung 2.3.51

Für Version 2.3.51 wurde die Profil-Galerie optisch erneut verfeinert und die
Autoplay-Einstellung geprüft.

Geändert:

- der Bildwechsel arbeitet jetzt mit einer weicheren Fade/Slide-Animation mit
  leichtem Zoom statt mit dem markanteren Seitenwechsel aus 2.3.50
- die Galerie-Pfeile wurden dezenter gestaltet und als halbtransparente
  Glas-Buttons überarbeitet
- die Einstellung `Slider Autoplay` ist weiterhin aktiv: der Wert wird als
  `data-feuer-mannschaft-interval` in alle Profil-Slider geschrieben und im
  Frontend per `setInterval()` ausgewertet
- `0` deaktiviert das automatische Weiterblättern, außerdem pausiert
  Autoplay jetzt automatisch bei versteckter Browser-Registerkarte

## Erweiterung 2.3.50

Für Version 2.3.50 wurde die Galerie-Navigation in den Profilansichten
überarbeitet.

Geändert:

- die Profil-Galerie wechselt Bilder wieder mit einer weichen
  Slide-Animation statt mit hartem Umschalten
- die Karussellogik arbeitet ohne Bootstrap-Abhängigkeit und respektiert
  `prefers-reduced-motion`
- die Pfeile werden nun per CSS gezeichnet, damit keine zusätzlichen oder
  falsch codierten Zeichen mehr sichtbar werden
- fehlerhafte Sonderzeichen in der kompakten Profilvorlage wurden bereinigt

## Erweiterung 2.3.49

Für Version 2.3.49 wurde die Farbausgabe für ausgeschlossene Profilnamen in
den Frontend-Vorlagen korrigiert.

Geändert:

- `Farbe für ausgeschlossene Profilnamen` wird jetzt direkt als Style auf
  den Namen gesetzt, wenn `Im Gesamtzähler nicht mitzählen` aktiv ist
- die Korrektur gilt für `Team Raster`, `Team Raster Graustufen`,
  Standardkarten, Listenansicht und alle Profilvorlagen
- dadurch kann die Farbe nicht mehr durch `text-dark` oder Theme-CSS
  überdeckt werden

## Erweiterung 2.3.48

Für Version 2.3.48 wurde eine kontrollierte Cache-Bereinigung nach wichtigen
Plugin-Änderungen integriert.

Geändert:

- neue Einstellung `Cache nach Profiländerungen automatisch leeren` im Tab
  `Allgemein`
- nach Profil-, Galerie-, Status- und Lösch-Änderungen werden der
  WordPress-Objektcache, betroffene Anhange, Profilseiten, Kategoriearchive
  und Seiten mit Feuer-Mannschaft-Shortcodes bereinigt
- nach Template-/Listenfeld-Einstellungen und Backup-Restore werden
  betroffene Shortcode-Seiten ebenfalls bereinigt
- Kompatibilität mit LiteSpeed Cache, WP Rocket, W3 Total Cache,
  WP Super Cache und SiteGround Optimizer wurde ergänzt
- zusätzliche Hook-Schnittstelle `feuer_mannschaft_cache_purged` für eigene
  Cache-Integrationen

## Erweiterung 2.3.47

Für Version 2.3.47 wurde die Steuerung automatischer Updates in die
Plugin-Einstellungen verschoben.

Geändert:

- im Tab `Updates` gibt es jetzt eine Option zum Ein- oder Ausschalten
  automatischer WordPress-Hintergrund-Updates
- automatische Updates sind standardmäßig deaktiviert, damit Updates nicht
  unkontrolliert über WP-Cron oder Server-Tools laufen
- wenn die Option aktiviert wird, erlaubt der Plugin-Filter
  `auto_update_plugin` automatische Updates für Feuer-Mannschaft

## Erweiterung 2.3.46

Für Version 2.3.46 wurden automatische Hintergrund-Updates für das Plugin
deaktiviert.

Geändert:

- WordPress-Background-Updates über `auto_update_plugin` werden für
  `feuer-mannschaft/feuer-mannschaft.php` blockiert
- manuelle Updates über die Plugin-Übersicht bleiben weiter möglich
- der Update-Tab weist darauf hin, dass automatische Updates deaktiviert sind

## Erweiterung 2.3.45

Für Version 2.3.45 wurde der offizielle Release mit neuer
Graustufen-Teamansicht, Update-Prüfung und besserer mobiler Verwaltung
vorbereitet.

Geändert:

- neue Listenvorlage `Team Raster Graustufen` auf Basis von `Team Raster`
  mit einstellbarer Schwarz-Weiß-Stärke
- Portraitbilder in Graustufen-Vorlagen werden beim Hover wieder farbig
  dargestellt
- für Profile mit `Im Gesamtzähler nicht mitzählen` kann eine eigene
  Farbe nur für den Profilnamen eingestellt werden
- die mobile Adminliste `Alle Profile` zeigt nur noch Titel und Kategorie,
  damit die Ansicht wie die WordPress-Standardliste lesbar bleibt
- in den Einstellungen gibt es einen eigenen Tab `Updates` mit manueller
  Prüfung des Update-Servers
- `index.php` wurde als Präsentationsseite mit Plugin-Vorteilen,
  Funktionen, Einstellungen, Vorlagen, Projektdaten und Versionshistorie
  aufgebaut

## Erweiterung 2.3.44

Für Version 2.3.44 wurde die Entwicklerseite des Plugins vereinfacht.

Geändert:

- `index.php` verwendet jetzt ein schlichtes Layout ohne aufwendige
  Landing-Page-Elemente
- Plugin-Informationen, Funktionen, Einstellungen, Shortcodes, Vorlagen und
  Historie werden zeilenweise und technisch klar dargestellt
- die Seite eignet sich damit besser als direkte Dokumentationsseite im
  Entwicklerordner

## Erweiterung 2.3.43

Für Version 2.3.43 wurden die Galeriesteuerung im Profil und eine neue
Kartenansicht für die Mannschaftsseite erweitert.

Geändert:

- die Slider-Pfeile der Profilgalerien verwenden jetzt eigene
  `feuer-mannschaft`-Klassen statt allgemeiner Bootstrap-Icon-Klassen
- neue Listenvorlage `Graustufen-Karten` für die Ausgabe aller Teilnehmer
  mit ausgebleichten Portraitbildern
- in den Einstellungen gibt es einen Prozentwert für die Graustufe dieser
  Kartenansicht

## Erweiterung 2.3.42

Für Version 2.3.42 wurde eine eigene Landing-Page für den
Entwicklerordner des Plugins angelegt.

Geändert:

- im Plugin-Hauptordner gibt es jetzt eine `index.php`, die Beschreibung,
  Funktionen, Beispiele und Links zum Plugin anzeigt
- die Versionshistorie der Landing-Page wird direkt aus `HISTORIE.md`
  geladen
- aktuelle Basisdaten wie Version, Download-Link und Vorlagen werden direkt
  aus den Projektdateien gelesen

## Erweiterung 2.3.41

Für Version 2.3.41 wurden Reste der früher entfernten Site-Registry
vollständig aus dem Plugin entfernt.

Geändert:

- der Tab `Verwendung` mit `Write Key` und `Read Key` wurde aus den
  Einstellungen entfernt
- alte Registry-Hooks, Dateien und Dokumentationshinweise wurden gelöscht
- verbliebene Registry-Einstellungen und geplante Cron-Ereignisse werden
  einmalig bereinigt

## Erweiterung 2.3.40

Für Version 2.3.40 wurde die mobile Adminansicht der Teilnehmerprofile
nachgebessert.

Geändert:

- in der mobilen Teilnehmerliste im WordPress-Backend bleibt das Foto jetzt
  sichtbar und wird links in die Zeile eingebettet
- die Bearbeitungsansicht eines Profils wird auf kleinen Displays auf volle
  Breite gesetzt
- die Fotogalerie in der Profilbearbeitung wird mobil einspaltig dargestellt

## Erweiterung 2.3.39

Für Version 2.3.39 wurde die Erstellung des Release-Archivs korrigiert.

Geändert:

- das Release-ZIP wird jetzt mit standardkonformen Archivpfaden erzeugt, die
  auf Linux-Hostings sauber entpackt werden
- verschachtelte `.zip`-Dateien aus dem Projekt werden beim Packen nicht mehr
  in das Plugin-Release übernommen
- damit wird insbesondere der Ordner `assets` beim Entpacken robuster
  behandelt

## Erweiterung 2.3.38

Für Version 2.3.38 wurde der Update-Mechanismus in WordPress robuster
gemacht.

Geändert:

- verfügbare Plugin-Updates werden jetzt auch dann in die Plugin-Liste
  eingetragen, wenn WordPress noch mit einem vorhandenen `update_plugins`-
  Transient arbeitet
- die installierte Version wird beim Vergleich aus dem WordPress-Transient
  übernommen, falls sie dort vorhanden ist
- nach einem erfolgreichen Upgrade werden sowohl das Remote-Metadaten-Cache
  als auch der WordPress-Update-Transient gelöscht

## Erweiterung 2.3.37

Für Version 2.3.37 wurde die Listenansicht auf der Website optisch neu
aufgebaut und gegen Theme-Konflikte abgesichert.

Geändert:

- die Frontend-Liste nutzt jetzt eigene Header-, Karten- und Button-Stile
  statt unscharfer Mischungen aus allgemeinen Hilfsklassen
- die Listenzeilen wurden visuell sauberer gefasst, inklusive Rollenlabel,
  Titel-Link und Aktionsbutton
- die mobile Darstellung auf der Website bleibt kompakt und lesbar mit
  stabiler Bild-/Text-Aufteilung

## Erweiterung 2.3.36

Für Version 2.3.36 wurden die mobile Teilnehmerliste in der WordPress-
Adminansicht und das Layout der Einstellungen überarbeitet.

Geändert:

- die Teilnehmerliste im Admin blendet auf kleinen Displays unnötige
  Spalten aus und lässt Name sowie Aktionen sauber umbrechen
- die Einstellungen nutzen jetzt klarere Formular-Karten statt roh wirkender
  Tabellenzeilen
- die mobilen Formularzeilen der Einstellungen wurden für schmale Displays
  optisch und technisch sauber gestapelt

## Erweiterung 2.3.35

Für Version 2.3.35 wurde der Update-Prozess auf versionsbezogene ZIP-Pfade
umgestellt.

Geändert:

- das Update-Manifest verweist jetzt auf
  `release/<version>/feuer-mannschaft.zip`
- das Build-Skript erzeugt Release-Pakete jetzt in
  `release/<version>/feuer-mannschaft.zip`
- zusätzlich wird ein Alias unter `release/latest/feuer-mannschaft.zip`
  erzeugt
- `update.json` bleibt als stabile Update-Quelle im Hauptordner erhalten

## Erweiterung 2.3.34

Für Version 2.3.34 wurde die Listenansicht der Teilnehmer für mobile
Geräte neu aufgebaut.

Geändert:

- die Listenzeile nutzt auf kleinen Displays jetzt eine kompakte Zweispalten-
  Struktur mit Bild links und Inhalten rechts
- das Teilnehmerfoto bleibt mobil als kleine Vorschau sichtbar und rutscht
  nicht mehr unter Name oder Überschrift
- Beschreibung, Metadaten und der Button `Profil ansehen` wurden für
  schmale Ansichten neu ausgerichtet

## Erweiterung 2.3.32

Für Version 2.3.32 wurde der Autorenname vereinheitlicht.

Geändert:

- der Plugin-Header verwendet jetzt durchgängig den Namen `Walter Färber`
- Dokumentationsbereiche mit Autorenangabe wurden auf `Walter Färber`
  aktualisiert
- das Update-Manifest wurde für die neue Version angehoben

## Erweiterung 2.3.31

Für Version 2.3.31 wurden Plugin-, Entwickler- und Update-Domänen auf
`wdmin.com` umgestellt.

Geändert:

- Plugin-Header, Update-Basis-URL und Manifest verweisen jetzt auf
  `https://wdmin.com/plugins/feuer-mannschaft/`
- Entwickler-Links in Plugin-Infos, Updater und Dokumentation wurden auf
  `https://wdmin.com/` umgestellt
- Release- und Deployment-Hinweise nutzen jetzt durchgängig die neue Domain

## Erweiterung 2.3.30

Für Version 2.3.30 wurde der Stand für GitHub und den späteren
Release-/Update-Prozess vorbereitet.

Geändert:

- neue Dateien `README.md` und `DEPLOYMENT.md` dokumentieren Projektstruktur,
  Release-Ablauf und Serverbereitstellung
- neue Git-Dateien `.gitignore` und `.gitattributes` bereiten das Repository
  für GitHub und saubere Exporte vor
- neues Werkzeug `tools/build-release-package.ps1` erstellt ein
  auslieferbares Plugin-ZIP für Server und Releases

## Erweiterung 2.3.29

Für Version 2.3.29 wurde eine eigene Update-Prüfung für externe
Plugin-Releases vorbereitet.

Geändert:

- neue Klasse `includes/class-feuer-mannschaft-updater.php` prüft
  `https://wdmin.com/plugins/feuer-mannschaft/update.json`
- bei neuerer Remote-Version meldet WordPress ein verfügbares Update und
  zeigt einen Admin-Hinweis an
- neues Manifest `update.json` beschreibt Download-URL, Versionsdaten und
  Plugin-Informationen für das Update-Modal

## Erweiterung 2.3.28

Für Version 2.3.28 wurde eine technische Projektdokumentation für
Dateien und PHP-Funktionen ergänzt.

Geändert:

- neues Werkzeug `tools/build-plugin-docs.ps1` erzeugt eine aktuelle
  Projektdokumentation direkt aus dem Quellstand
- neue Datei `DOKUMENTATION.md` dokumentiert Dateistruktur und
  Funktionsverzeichnis
- die Dokumentation ist so aufgebaut, dass Dateipfade und Zeilennummern bei
  Reviews und späterer GitHub-Nutzung nachvollziehbar bleiben

## Erweiterung 2.3.27

Für Version 2.3.27 wurde eine zweite neue Einzelansicht als
strukturiertes Dossierprofil hinzugefügt.

Geändert:

- neues Einzel-Template `Dossierprofil` trennt Bild, Fakten und Navigation in
  eine eigene Seitenleiste
- Hauptinhalt, Erwähnungen und weitere Mitglieder werden als getrennte
  Inhaltskarten dargestellt
- auf großen Displays bleibt die Seitenleiste sticky, auf kleinen Displays
  wechselt das Layout automatisch in eine untereinander lesbare Reihenfolge

## Erweiterung 2.3.26

Für Version 2.3.26 wurde ein weiterer Frontend-Stil für die
Teilnehmer-Detailseite als Magazinprofil ergänzt.

Geändert:

- neues Einzel-Template `Magazinprofil` kombiniert einen großen Hero-Bereich
  mit Faktenkarten und einer klar getrennten Inhaltssektion
- Galerie-Slider, Profildaten, Erwähnungen und Navigation wurden in das neue
  Layout integriert
- der Stil reagiert responsiv und stapelt Hero, Fakten und Inhaltsbereiche auf
  mobilen Geräten sauber um

## Erweiterung 2.3.25

Für Version 2.3.25 wurde eine zweite Archivansicht mit kompakten
Verzeichnis-Kacheln hinzugefügt.

Geändert:

- neues Archiv-Template `Verzeichnis Kacheln` zeigt Teilnehmer in dichten,
  horizontalen Karten mit Foto, Kurztext und Fakten
- die Gesamtzahl aktiver Mitglieder wird im Kopfbereich der Ansicht
  hervorgehoben
- responsive Frontend-Stile stellen sicher, dass die Kacheln auf mobilen
  Geräten auf eine klar lesbare Einspalten-Ansicht umschalten

## Erweiterung 2.3.24

Für Version 2.3.24 wurde eine neue Archivansicht mit hervorgehobenem
Spotlight-Profil ergänzt.

Geändert:

- neues Archiv-Template `Spotlight und Liste` hebt ein Mitglied groß im
  Seitenkopf hervor
- die restlichen Mitglieder werden darunter in einer kompakten, mobil
  lesbaren Reihenansicht dargestellt
- zusätzliche Frontend-Stile sorgen für eine eigenständige
  Highlight-Darstellung ohne Abhängigkeit vom Theme

## Erweiterung 2.3.23

Für Version 2.3.23 wurden die Standardkataloge aktualisiert und das
Speichern der Listenfelder korrigiert.

Behoben:

- die Default-Einträge für Dienstgrad, Funktion und Ausbildung wurden auf
  die neuen Vorgaben umgestellt
- abgewählte Listenfelder bleiben beim Speichern nicht mehr als alte
  Checkbox-Werte hängen
- leere oder entfernte Zusatzfelder werden in den Profil-Metadaten jetzt
  sauber bereinigt

## Erweiterung 2.3.22

Für Version 2.3.22 können zusätzliche Listenfelder frei in den
Plugin-Einstellungen angelegt werden.

Geändert:

- neue Zusatzfelder können mit Name, Beschreibung, Auswahlmodus und eigenen
  Einträgen angelegt werden
- Teilnehmerprofile zeigen diese Felder automatisch in der Bearbeitung und im
  Frontend an
- Archivierung, Backup und Restore übernehmen die neue Feldstruktur und
  bestehende Teilnehmerdaten weiterhin über die vorhandenen Meta-Exporte

## Erweiterung 2.3.21

Für Version 2.3.21 wurden Listenfelder technisch auf strukturierte
Einträge mit optionalen Links erweitert.

Geändert:

- Dienstgrad, Funktion und Ausbildung speichern Einträge jetzt als
  `Name + Link`
- hinterlegte Links werden im Profil und in der Schnellansicht des
  Teilnehmers als aktive Verweise ausgegeben
- die Einstellungen und die Profilpflege zeigen zu jedem Eintrag jetzt
  sowohl Text als auch optionale URL an

## Erweiterung 2.3.20

Für Version 2.3.20 wurde die Listenansicht auf mobilen Geräten neu
aufgebaut.

Geändert:

- Teilnehmerzeilen stapeln sich auf kleinen Displays jetzt sauber untereinander
- die Kurzinfos werden als besser lesbare Meta-Pills statt als enge Pipe-Zeile
  ausgegeben
- der Profil-Button nimmt mobil die volle Breite ein und ist dadurch deutlich
  leichter bedienbar

## Erweiterung 2.3.19

Für Version 2.3.19 wurde das interne Versions-Snapshot-Werkzeug an die
neue Ablagestruktur angepasst.

Geändert:

- `tools/create-version-snapshot.ps1` erzeugt neue Stände jetzt unter
  `Version/<Versionsnummer>/`
- der alte Pfad `versions/v.<nummer>` wird vom Werkzeug nicht mehr benutzt
- die Snapshot-Erstellung folgt damit derselben Struktur wie die in diesem
  Durchlauf angelegten Versionen 2.3.14 bis 2.3.18

## Erweiterung 2.3.18

Für Version 2.3.18 wurde das Speichern von Teilnehmer-Profilen
fehlersicherer aufgebaut.

Behoben:

- der WordPress-Beitrag wird jetzt zuerst mit `wp_update_post(..., true)`
  aktualisiert und auf `WP_Error` geprüft
- Meta-Felder, Kategorien und Galerie-Dateien werden erst dann geschrieben,
  wenn die eigentliche Beitragsaktualisierung erfolgreich war
- Teil-Speicherungen mit bereits veränderten Neben-Daten bei einem
  fehlgeschlagenen `post`-Update werden dadurch vermieden

## Erweiterung 2.3.17

Für Version 2.3.17 wurde der Frontend-Bereich von einer externen
Bootstrap-Abhängigkeit gelöst.

Geändert:

- Listen, Karten, Buttons, Modal-Fenster und Slider nutzen jetzt einen
  eigenen CSS-Kompatibilitätslayer aus dem Plugin
- die Schnellansicht arbeitet nicht mehr über Bootstrap-Datenattribute,
  sondern über ein eigenes Frontend-Skript
- das Einzelprofil-Template enthält keine doppelten Inline-Skripte und
  Inline-Styles mehr

Behoben:

- die Karten-Schnellansicht lässt sich jetzt wieder direkt aus der
  Modal-Ansicht öffnen
- Frontend-Layouts und Interaktionen funktionieren jetzt auch auf Themes,
  die selbst kein Bootstrap laden

## Erweiterung 2.3.16

Für Version 2.3.16 wurde die Installation und Aktualisierung der
Log-Tabelle technisch überarbeitet.

Behoben:

- die Log-Tabelle wird bei Updates jetzt über `dbDelta()` an das
  erwartete Schema angepasst
- die gespeicherte Schema-Version wird erst dann aktualisiert, wenn alle
  benötigten Spalten und Indizes vorhanden sind
- künftige Tabellen-Erweiterungen können dadurch sauber migriert werden,
  statt stillschweigend übersprungen zu werden

## Erweiterung 2.3.15

Für Version 2.3.15 wurde die Galerie-Wiederherstellung aus Archiven
fehlertoleranter gemacht.

Behoben:

- beim Restore bleibt die bisherige Galerie eines Profils jetzt erhalten,
  solange die neue Galerie noch nicht vollständig importiert wurde
- erst nach einem erfolgreichen Komplettimport werden alte Galerie-Dateien
  gelöscht und durch die wiederhergestellten Bilder ersetzt
- bricht der Import unterwegs ab, werden nur temporär angelegte neue
  Attachments entfernt

## Erweiterung 2.3.14

Für Version 2.3.14 wurde das Entfernen von Galerie-Fotos im
Teilnehmer-Editor abgesichert.

Behoben:

- beim Speichern werden nur noch Anhänge gelöscht, die bereits zur
  Galerie des gerade bearbeiteten Profils gehören
- zusätzlich wird vor dem Löschen jedes Bildes die WordPress-Berechtigung
  für das jeweilige Attachment geprüft
- manipulierte Requests können dadurch keine fremden Medien mehr über den
  Galerie-Dialog mitlöschen

## Erweiterung 2.3.13

Für Version 2.3.13 wurde die Foto-Vorschau im Editor eines Teilnehmers
kompakter aufgebaut.

Geändert:

- die Vorschaubilder in `Fotos hochladen` verwenden jetzt kleinere und dichtere
  Karten im Bearbeitungsbereich
- die Bildflächen zeigen Fotos nicht mehr hart angeschnitten, sondern
  vollständiger innerhalb eines kompakten Rahmens
- auch das Standardfoto im Teilnehmer-Editor folgt jetzt derselben kompakteren
  Vorschau-Darstellung

## Erweiterung 2.3.12

Für Version 2.3.12 wurde die Bildfläche in den Karten von
`Weitere Mitglieder` technisch vereinheitlicht.

Geändert:

- die Kartenbilder verwenden jetzt eine feste Rahmenproportion aus den
  Plugin-Einstellungen für Kartenbild Breite und Höhe
- unterschiedliche Originalgrößen der Fotos führen dadurch nicht mehr zu
  versetzten oder unterschiedlich hohen Karten
- der Bildlink der Karte wurde als Blockelement vereinheitlicht, damit die
  Bildfläche sauber die ganze Kartenbreite nutzt

## Erweiterung 2.3.11

Für Version 2.3.11 wurde die Auswahl der Einträge im Bereich
`Weitere Mitglieder` korrigiert.

Geändert:

- der Block verwendet nicht mehr immer nur die ersten passenden Profile einer
  Kategorie
- stattdessen wird die Liste jetzt relativ zur Position des aktuell geöffneten
  Profils aufgebaut und ändert sich beim Wechsel zu einem anderen Teilnehmer
- die Korrektur wirkt für Standardprofil und Kompaktprofil

## Erweiterung 2.3.10

Für Version 2.3.10 wurde die Darstellung der Bilder im Bereich
`Weitere Mitglieder` vereinheitlicht.

Geändert:

- die Team-Karte verwendet in Einzelprofilen und in der Team-Übersicht jetzt
  dieselbe saubere Spaltenstruktur ohne doppelte Bootstrap-Spalten
- die Kartenbreite und das Bildverhalten wurden so angepasst, dass alle Fotos
  in `Weitere Mitglieder` gleich groß und sauber zugeschnitten erscheinen

## Erweiterung 2.3.9

Für Version 2.3.9 wurde der allgemeine Teilnehmerzähler für Karten mit
`Eigener Link` korrigiert.

Geändert:

- unter `Eigener Link` gibt es jetzt eine separate Option, mit der ein Eintrag
  vom allgemeinen Teilnehmerzähler ausgeschlossen werden kann
- der Shortcode `[feuer_mannschaft_anzahl]` zählt nun alle aktiven Profile und
  lässt nur noch ausdrücklich markierte Einträge aus
- Änderungen an dieser Option werden im Änderungsprotokoll mit erfasst

## Erweiterung 2.3.4

Für Version 2.3.4 wurde die Idee einer gesonderten Einladungskarte wieder
entfernt und durch eine schlichte Link-Erweiterung ersetzt.

Geändert:

- Karten mit freiem Platz oder Mitgliederwerbung verwenden jetzt wieder das
  identische Layout normaler Mannschaftsprofile
- statt eines separaten Schalters gibt es in der Bearbeitungsmaske nur noch
  ein optionales Feld `Eigener Link`
- wenn dieser Link gesetzt ist, verweisen Karte und Button auf diesen Link
  statt auf die Profilseite
- das experimentelle Sonder-Layout und die zugehörigen Templates wurden
  wieder entfernt

Bereinigt:

- keine spezielle farbliche Hervorhebung mehr für Platzhalter-Karten
- keine zusätzliche Umschalt-Logik mehr in der Bearbeitungsmaske
- Verweise mit eigenem Link werden aus Erwähnungen und aus der normalen
  Profil-Navigation ausgehalten

## Erweiterung 2.3.3

Für Version 2.3.3 wurde ein neuer Eintragstyp für freie Plätze und
Mitgliederwerbung ergänzt.

Neu:

- Einträge können jetzt wahlweise als normales Mitgliedsprofil oder als
  `Einladungskarte` gespeichert werden
- Einladungskarten unterstützen einen frei pflegbaren Titel, Text aus dem
  Editor, ein Bild und einen Ziel-Link
- Karten wie `Platz frei` oder `Werde Mitglied` werden in allen
  Mannschaftslisten im gleichen Stil wie normale Profile ausgegeben
- die Bearbeitungsmaske trennt nun sauber zwischen Profilfeldern und
  Feldern für Einladungskarten
- zusätzliche interne Frontend- und Admin-Templates wurden ausgelagert,
  damit diese Bereiche einfacher angepasst werden können

Behoben:

- Erwähnungen behandeln Einladungskarten nicht als Personenprofile
- die Profil-Liste in der Administration kann jetzt auch Einladungskarten
  als normale Feuer-Mannschaft-Einträge verwalten

## Erweiterung 2.3.2

Für Version 2.3.2 wurde ein kritischer Fehler in der Profil-Liste der
WordPress-Administration behoben.

Behoben:

- fehlender Berechtigungs-Wrapper `can_remove_member()`, der beim Rendern
  der Zeilenaktionen auf `Alle Profile` zu einem Fatal Error führte
- dadurch funktionieren die Profil-Liste, die Zeilenaktionen und die
  Entfernen-Prüfung wieder korrekt

Ergebnis:

- `Feuer-Mannschaft -> Alle Profile` lässt sich wieder ohne kritischen
  Fehler öffnen
- Archivieren, Aktivieren und Entfernen können wieder sauber geprüft werden

## Projektziel

Das Plugin wurde erstellt, um Mannschaftsprofile sauber und getrennt von
anderen Einsatz- oder Statistikfunktionen zu verwalten.

Ziel war eine Lösung, mit der Personenakten mit Fotos, Zusatzfeldern und
einer einfachen Frontend-Darstellung gepflegt werden können.

## Entstehung

### 1. Grundidee

Am Anfang stand die Anforderung, Mannschaftsmitglieder mit folgenden Daten
zu verwalten:

- Foto
- Vorname
- Nachname
- Eintrittsjahr
- Dienstgrad
- Funktion
- Ausbildung
- Beschreibung
- Position in der Liste

### 2. Erste Plugin-Struktur

Zunächst wurde ein eigenständiges Plugin für Mannschaftsprofile aufgebaut.
Dabei wurden Verwaltungsfelder, Bild-Uploads, Wasserzeichen und eine
Frontend-Ausgabe eingeführt.

### 3. Diskussion zur Verbindung mit Einsatzberichte

Im weiteren Verlauf wurde untersucht, ob `Feuer-Mannschaft` mit
`Einsatzberichte` zusammengelegt oder synchronisiert werden soll.

Dabei wurde deutlich:

- Mannschaftsprofile und Einsatz-Teilnehmer haben unterschiedliche Aufgaben
- eine zu enge Kopplung führt schnell zu doppelten oder unklaren Daten
- die Profilverwaltung sollte eigenständig bleiben

### 4. Rückkehr zur klaren Trennung

Daraufhin wurde entschieden:

- `Feuer-Mannschaft` bleibt ein eigenes Plugin
- `Einsatzberichte` bleibt funktional getrennt
- das Layout von `Feuer-Mannschaft` darf sich optisch an `Einsatzberichte`
  orientieren, die Datenstruktur aber nicht

### 5. Umstellung auf normale WordPress-Beiträge

Später wurde beschlossen, Mannschaftsprofile nicht mehr als eigenen
Custom Post Type zu speichern, sondern als normale WordPress-Beiträge.

Gründe:

- bessere Einbindung in WordPress
- leichtere Nutzung von Kategorien
- bessere Nachvollziehbarkeit im Blog-System
- einfachere Erweiterbarkeit für spätere Theme-Anpassungen

### 6. Kategorien als Steuerung

Im Plugin wurde anschließend eine Einstellung eingeführt, über die
festgelegt werden kann, welche Kategorien für Mannschaftsprofile erlaubt
sind.

Beim Anlegen eines Profils wird dann aus diesen Kategorien eine passende
Kategorie ausgewählt.

### 7. Archiv-Konzept

Ein wichtiger Schritt war die Entscheidung, Profile nicht standardmäßig zu
löschen.

Stattdessen:

- können Profile archiviert werden
- bleiben historische Daten erhalten
- werden archivierte Profile auf der Website blockiert

Nur die Hauptadministration darf Dubletten oder ungültige Datensätze
endgültig entfernen.

### 8. Frontend und Bedienung

Danach wurde die Darstellung vereinfacht und an den Stil von
`Einsatzberichte` angenähert:

- einfache Bootstrap-Ausgabe
- klare Listenansicht
- Einzelprofil mit Navigation
- weitere Profile unterhalb der Akte

### 9. Vorlagen-System für das Frontend

Im nächsten Schritt wurde die Ausgabe in eigene Template-Dateien ausgelagert.

Seitdem gilt:

- Listen-Vorlagen liegen in `templates/uebersicht`
- Profil-Vorlagen liegen in `templates/profil`
- Vorlagen werden automatisch erkannt und in den Einstellungen angeboten
- Shortcodes können Vorlagen direkt pro Einsatzort bzw. pro Seite überschreiben

### 10. Erweiterte Shortcodes für Website-Bausteine

Danach wurde die Shortcode-Ausgabe erweitert, damit einzelne Bereiche der
Website flexibler aufgebaut werden können.

Seitdem sind zusätzlich möglich:

- Ausgabe der Anzahl aktiver Mannschaftsprofile
- Ausgabe eines bestimmten Profils per Name, ID oder Slug
- Ausgabe eines zufälligen Profils
- Ausgabe von 2, 4 oder 8 zufälligen Profilkarten
- Standardseite der Mannschaft per Shortcode mit eigener Standardvorlage
- freie Kombination mit den Vorlagen aus `templates/uebersicht` und `templates/profil`

### 11. Menü- und Admin-Anpassungen

Zum Schluss wurde die WordPress-Admin-Navigation so angepasst, dass
`Mannschaft` ein eigenes Menü hat und die Verwaltung über normale
WordPress-Beitragsseiten läuft.

## Aktueller Stand

Das Plugin befindet sich aktuell auf folgendem Stand:

- eigenständiges Plugin
- Speicherung als normaler WordPress-Beitrag
- deutsche Verwaltungsoberfläche
- Foto-Upload mit Text-Wasserzeichen
- Kategorienutzung über WordPress
- Archivierung mit Frontend-Sperre
- Ausgabe per Shortcode, Einzelansicht, Kartenblock und Profilzähler
- frei wählbare Frontend-Vorlagen für Listen und Profile
- Standardseite per `[feuer_mannschaft]` und Standardprofil über `templates/profil/standard.php`
- eigene Seitenvorlage für `[feuer_mannschaft_profil]` ohne Sidebar der Theme-`page.php`

## Erweiterung 2.1.0

Für Version 2.1.0 wurden folgende Punkte ergänzt oder umgebaut:

- HTML-Ausgabe aus dem Hauptcode weiter in `templates/admin` und `templates/frontend` ausgelagert
- neue Service-Klassen in `includes` für Logs, Archive und Erwähnungen hinzugefügt
- Erwähnungsbereich auf Profilseiten oberhalb der Navigationsbuttons eingebaut
- Einstellung zum Aktivieren oder Deaktivieren des Erwähnungsbereichs ergänzt
- Post-Type-Auswahl für Erwähnungen in den Einstellungen ergänzt
- Auswahl-Listen für `Dienstgrad`, `Funktion` und `Ausbildung` in den Einstellungen umgesetzt
- Mehrfachauswahl für `Ausbildung` in der Teilnehmerakte umgesetzt
- Archivverwaltung mit Erstellen, Hochladen, Wiederherstellen, Download und Löschen ergänzt
- Log-Tabelle für Profil-, Archiv- und Einstellungsaktionen eingeführt
- Plugin-Version und Dokumentation aktualisiert

## Erweiterung 2.1.1

Für Version 2.1.1 wurden die Listenfelder und Profilschalter weiter umgebaut:

- `Listenfelder` in den Einstellungen auf einzelne wiederholbare Eingabefelder mit `hinzufügen` und `entfernen` umgestellt
- Pflichtauswahl einer Ersetzung eingebaut, wenn entfernte Werte noch in Profilen verwendet werden
- `Dienstgrad` im Profil auf exklusive Switch-Auswahl umgestellt
- `Funktion` und `Ausbildung` im Profil auf mehrfache Switch-Auswahl umgestellt
- einmalige Leerung der bisherigen Werte für `Dienstgrad`, `Funktion` und `Ausbildung` in aktiven Profilen beim Update vorbereitet
- Admin-JavaScript und CSS für wiederholbare Felder und Switch-Darstellung erweitert

## Erweiterung 2.1.2

Für Version 2.1.2 wurden die Erwähnungen im Beitragseditor erweitert:

- neuer Kurzcode `[feuer_mannschaft_person id="..."]` für die verlinkte Ausgabe eines Teilnehmernamens hinzugefügt
- Hilfebereich im Beitragseditor eingebaut, der zu jeder ausgewählten Person Vorschau, Profil-Link und Kurzcode anzeigt
- Kopieren- und Einfügen-Funktion für die Kurzcodes im Editor ergänzt
- ACF-Relationship-Feld und Plugin-Fallback für `Erwähnte Personen` mit derselben Kurzcode-Hilfe verbunden
- weitere sichtbare Plugin-Texte in Richtung korrekter deutscher Umlaute überarbeitet

## Erweiterung 2.1.3

Für Version 2.1.3 wurde die Kurzcode-Übersicht in den Einstellungen wieder eingebaut:

- Abschnitt `Kurzcode-Übersicht` unter `Feuer-Mannschaft -> Einstellungen -> Allgemein` zurückgebracht
- Übersicht für Mannschaftsliste, einzelnes Profil, Profil-Link-Name, Profilanzahl und Profilkarten ergänzt
- neuer Kurzcode `[feuer_mannschaft_person]` direkt in die Einstellungen aufgenommen

## Erweiterung 2.1.4

Für Version 2.1.4 wurden Aktivierung und vollständige Deinstallation des Plugins erweitert:

- bei der Aktivierung werden Standard-Einstellungen, Log-Tabelle, `uploads/feuer-mannschaft` und `uploads/feuer-mannschaft-backups` wieder sauber angelegt
- Schutzdateien wie `index.php` und `.htaccess` werden für die vom Plugin erzeugten Upload-Ordner automatisch erstellt
- neues `uninstall.php` entfernt Mannschaftsprofile, Alt-Daten, Galerie-Anhänge, Erwähnungs-Metadaten, Log-Tabelle, Optionen, Transients und Backup-Dateien komplett
- übrig gebliebene temporäre Backup-Ordner werden bei der Deinstallation ebenfalls gelöscht

## Erweiterung 2.1.5

Für Version 2.1.5 wurde die Darstellung von Mehrfachwerten in Profilen verbessert:

- `Funktion` und `Ausbildung` werden in der Profilansicht nicht mehr als durch Kommas getrennte Zeichenkette ausgegeben
- jeder einzelne Wert wird nun als eigenes `span`-Element mit eigener Gestaltung gerendert
- die neue Darstellung gilt für Standardprofil, Kompaktprofil und die Schnellansicht im Modal

## Erweiterung 2.1.6

Für Version 2.1.6 wurden Listenfelder und Auswahlbereiche weiter verbessert:

- Standardwerte für `Dienstgrad`, `Funktion` und `Ausbildung` werden bei leeren Listen automatisch in die Einstellungen übernommen
- die Listenfelder in den Einstellungen wurden als getrennte, volle Breite einnehmende Bereiche neu aufgebaut
- die Auswahlfelder in der Teilnehmerakte für `Dienstgrad`, `Funktion` und `Ausbildung` erscheinen jetzt als volle Breite einnehmende Auswahlbereiche mit angenehmerer Anordnung
- die neuen Standardlisten werden auch bei Neuinstallationen direkt als Grundeinstellung gesetzt

## Erweiterung 2.1.7

Für Version 2.1.7 wurde das Verhalten der Standardlisten an das gewünschte Setup angepasst:

- `Dienstgrad`, `Funktion` und `Ausbildung` bleiben in den Einstellungen vollständig bearbeitbar
- Standardwerte werden nur noch als Ausgangsbasis für eine saubere Neuinstallation verwendet
- es findet keine automatische Nachbefüllung leerer Listen mehr in bereits bestehenden Installationen statt

## Erweiterung 2.1.8

Für Version 2.1.8 wurde das doppelte Beschreibungsfeld in der Teilnehmerakte bereinigt:

- das untere Feld `Beschreibung` unterhalb von `Position in der Liste` und `Kategorie` wurde entfernt
- die Beschreibung wird nun nur noch über den regulären WordPress-Editor gepflegt
- beim Speichern wird der Editor-Inhalt weiterhin mit den Plugin-Daten synchronisiert

## Erweiterung 2.1.9

Für Version 2.1.9 wurde die Anzeige der Bearbeiter in den Revisionen verbessert:

- in `Revisionen` wird bei Mannschaftsprofilen nicht mehr nur der Login des Administrators verwendet
- wenn im Benutzerprofil Vorname und Nachname gepflegt sind, wird stattdessen dieser Klarname angezeigt
- die Anpassung greift für die Bearbeitungsansicht und die zugehörigen Revisionsdaten

## Erweiterung 2.1.10

Für Version 2.1.10 wurde die Admin-Kontexterkennung für Mannschaftsprofile korrigiert:

- die Umschaltung auf `Feuer-Mannschaft > Alle Profile` greift nur noch auf echten Profil-Bearbeitungsseiten
- `Beiträge > Alle Beiträge` bleibt wieder die normale WordPress-Beitragsliste
- die Menü-Markierung des Plugins wird nicht mehr irrtümlich auf Standard-Beitragsseiten übernommen

## Erweiterung 2.1.11

Für Version 2.1.11 wurde ein Standard-Profilfoto für Teilnehmer ohne eigenes Bild ergänzt:

- in den allgemeinen Einstellungen kann jetzt ein Standardfoto über die WordPress-Mediathek ausgewählt oder entfernt werden
- wenn einem Teilnehmer noch kein eigenes Foto zugeordnet ist, wird automatisch dieses Standard-Profilfoto angezeigt
- die Vorschau gilt für Profilseiten, Übersichten und die Admin-Liste der Profile

## Erweiterung 2.1.12

Für Version 2.1.12 wurde die Einstellung für das Standard-Profilfoto in den Einstellungen sichtbarer platziert:

- das Feld für das Standard-Profilfoto steht jetzt im Tab `Allgemein` direkt unter `Watermark`
- die Beschriftung weist jetzt explizit darauf hin, dass das Bild bei fehlendem Teilnehmerfoto verwendet wird

## Erweiterung 2.1.13

Für Version 2.1.13 wurde die Bearbeitung von Teilnehmernamen korrigiert:

- `Quick Edit` steht für Mannschaftsprofile wieder zur Verfügung
- Namensänderungen über den normalen Beitrags-Titel werden wieder in `Vorname` und `Nachname` übernommen
- beim schnellen Bearbeiten bleiben bestehende Profilfelder wie Kategorie, Funktion und Ausbildung erhalten

## Erweiterung 2.1.14

Für Version 2.1.14 wurde eine lokale Versionsablage für den gesamten Plugin-Stand hinzugefügt:

- neue Snapshots werden in `versions/v.x.y` als vollständige Plugin-Kopie gespeichert
- dafür wurde das Hilfsskript `tools/create-version-snapshot.ps1` angelegt
- der Ordner `versions` wird beim Kopieren bewusst ausgeschlossen, damit keine rekursiven Sicherungen entstehen

## Erweiterung 2.1.15

Für Version 2.1.15 wurde das Standard-Profilfoto enger mit dem Teilnehmerprofil verknüpft:

- wenn ein Profil kein eigenes Foto hat, wird das konfigurierte Standard-Profilfoto automatisch auch als Beitragsbild gesetzt
- dieses Standardfoto kann im Profil nun manuell entfernt oder wieder aktiviert werden, ohne die zentrale Datei aus den Einstellungen zu löschen
- bestehende Profile ohne Foto werden nach dem Update einmalig mit dem Standard-Profilfoto synchronisiert

## Erweiterung 2.1.16

Für Version 2.1.16 wurden Kommentare für Mannschaftsprofile standardmäßig deaktiviert:

- beim Speichern von Mannschaftsprofilen werden `Kommentare` und `Pings` nun immer auf `geschlossen` gesetzt
- die zugehörigen WordPress-Diskussionsboxen werden im Profil-Editor ausgeblendet
- bereits bestehende Profile mit offenen Kommentaren werden nach dem Update einmalig auf `geschlossen` synchronisiert

## Erweiterung 2.1.17

Für Version 2.1.17 wurde der sichtbare Plugin-Name auf `Feuer-Mannschaft` umgestellt:

- der Plugin-Name in der WordPress-Pluginliste wurde auf `Feuer-Mannschaft` geändert
- die begleitende Dokumentation und Historie wurden auf den neuen Namen umgestellt

## Erweiterung 2.1.18

Für Version 2.1.18 wurde die eigene Log-Tabelle auf den neuen Tabellenpräfix `feuer_mannschaft` umgestellt:

- bei Neuinstallationen wird die Log-Tabelle jetzt als `wp_feuer_mannschaft_logs` beziehungsweise mit dem WordPress-Tabellenpräfix der jeweiligen Installation angelegt
- die Deinstallation entfernt sowohl die neue Tabellenbezeichnung als auch die bisherige Legacy-Tabelle
- vorhandene alte Log-Tabellen können beim Installieren automatisch auf den neuen Namen übernommen werden

## Erweiterung 2.1.19

Für Version 2.1.19 wurden alle sichtbaren Plugin-Kurzcodes auf den neuen Präfix `feuer_mannschaft` umgestellt:

- die Kurzcode-Übersicht in den Einstellungen zeigt jetzt durchgängig die neuen `feuer_mannschaft_*`-Varianten
- die Anleitung wurde für Liste, Profil, Zähler, Karten und Personen-Link auf den neuen Kurzcode-Präfix aktualisiert
- der alte Kurzcode-Präfix wurde aus der Dokumentation entfernt und durchgängig auf `feuer_mannschaft_*` umgestellt

## Erweiterung 2.3.1

Für Version 2.3.1 wurde die Archivfunktion auf Korrektheit bei Wiederherstellungen verbessert:

- Kategorien von Teilnehmerprofilen werden im Archiv jetzt zusätzlich über Slug und Namen gespeichert, damit sie auf Zielsystemen sauberer zugeordnet werden können
- Wiederherstellungen ersetzen bestehende Profilgalerien jetzt kontrolliert statt alte Anhänge stehen zu lassen
- wiederhergestellte Galerie-Dateien landen wieder im Plugin-Uploadordner `uploads/feuer-mannschaft`
- wenn ein Profil im Archiv keine Galerie hat, wird nach dem Restore der Defaultbild-Status wieder korrekt synchronisiert
- das Manifest wird vor dem eigentlichen Restore auf unvollständige Teilnehmer-, Galerie-, Erwähnungs- und Logdaten geprüft

## Erweiterung 2.3.0

Für Version 2.3.0 wurde das Plugin technisch, sicherheitsseitig und strukturell weiter bereinigt:

- verbliebene HTML-Ausgabe aus den Kernklassen wurde in zusätzliche Templates unter `templates/admin` und `templates/frontend` ausgelagert
- die Archivfunktion prüft hochgeladene ZIP-Dateien jetzt strenger auf Größe, Dateianzahl, unsichere Pfade und eine gültige `manifest.json`
- Log- und Archivmeldungen sowie Admin-Texte wurden auf den aktuellen Markenstand `Feuer-Mannschaft` vereinheitlicht
- die Log-Tabelle wird bei fehlender Tabelle nun defensiv neu angelegt, bevor geschrieben oder gelesen wird
- weitere veraltete oder inkonsistente Texte wurden auf das neue Branding und korrekte deutsche Umlaute umgestellt

## Erweiterung 2.2.0

Für Version 2.2.0 wurde das Plugin technisch vollständig auf `Feuer-Mannschaft` umgestellt:

- Hauptdatei, Klassen, Asset-Dateien und Template-Dateien wurden auf das neue Namensschema `feuer-mannschaft` beziehungsweise `feuer_mannschaft` umbenannt
- das Plugin verlangt jetzt mindestens PHP `8.0` und blockiert die Aktivierung auf älteren PHP-Versionen
- Einstellungen, Upload-Ordner, Tabellenname, Admin-Slugs, Hooks und interne Funktionsnamen wurden auf den neuen Präfix vereinheitlicht

## Versionsstand

- Version: 2.3.32
- Autor: Walter Färber
- Website: https://wdmin.com

