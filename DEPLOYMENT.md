# Deployment und Update-Ablauf

> Entwickelt von **Walter Färber** · [wdmin.com](https://wdmin.com/)

## Zielbild

Die empfohlene Trennung ist:

- GitHub: Quellcode, Dokumentation, Historie, Skripte
- `wdmin.com`: veröffentlichtes `update.json` und das auslieferbare ZIP
- WordPress-Zielseite: installiert das Plugin normal über das ZIP oder über vorhandene Updates

## Serverstruktur für Updates

Ab 2.7.20 fragt das Plugin diese Adresse ab:

- `https://wdmin.com/projekt/plugins/feuer-mannschaft/`

Dort sollten mindestens diese Dateien liegen:

```text
/projekt/plugins/feuer-mannschaft/
  index.php
  update.json
  feuer-mannschaft.zip
```

Das Plugin zeigt in der Verwaltung und in Fehlermeldungen keine Ordnerpfade des
Update-Servers. Anfragen an wdmin.com senden nur „Feuer-Mannschaft/<Version>“,
keine Adresse der Website und keinen Plugin-Pfad.

Empfehlung für die Ablage auf dem Server:

- eigener Ordner außerhalb des WordPress-Plugin-Verzeichnisses der Zielseite
- direkter HTTPS-Zugriff ohne Login oder Cookie

## Was für Updates zwingend nötig ist

1. `update.json` muss eine höhere Version als das installierte Plugin melden.
2. `download_url` in `update.json` muss auf das aktuelle ZIP zeigen.
3. Das ZIP muss im Inneren den Plugin-Hauptordner `feuer-mannschaft/` enthalten.
4. In `feuer-mannschaft.php` muss dieselbe Version stehen wie im Manifest.

`update.json` ist ein Artefakt des Update-Servers und wird bewusst nicht in
das Plugin-ZIP aufgenommen. So kann die SHA-256-Prüfsumme des ZIPs nicht
durch eine im ZIP enthaltene, nachträglich geänderte Manifestdatei
unbrauchbar werden.

## Release-Schritte

1. Quellcode ändern.
2. Version in `feuer-mannschaft.php` anheben.
3. `HISTORIE.md` aktualisieren.
4. `update.json` auf dieselbe Version anheben.
5. Dokumentation neu erzeugen:

```powershell
powershell.exe -ExecutionPolicy Bypass -File .\tools\build-plugin-docs.ps1
```

6. Release-ZIP bauen:

```powershell
powershell.exe -ExecutionPolicy Bypass -File .\tools\build-release-package.ps1 -Version 2.3.62
```

7. Diese Dateien auf `wdmin.com/projekt/plugins/feuer-mannschaft/` hochladen:
   - `index.php`
   - `feuer-mannschaft.zip`
   - `update.json`

8. Installationen bis 2.7.19 fragen noch die alten Adressen ab
   (`wdmin.com/plugins/feuer-mannschaft/update.json`, bis 2.3.30 auch
   `walterfaerber.eu/plugins/feuer-mannschaft/update.json`). Dort ein
   `update.json` lassen, das auf das neue ZIP zeigt, bis alle Seiten 2.7.20 haben.

9. Danach in einer WordPress-Testinstallation `Dashboard -> Aktualisierungen` oder `Plugins` aufrufen und prüfen, ob das Update angeboten wird.

## Wie der Code im Repository liegen sollte

Empfohlene Struktur im GitHub-Repository:

- `assets/`, `includes/`, `templates/`: eigentlicher Plugin-Code
- `tools/`: lokale Hilfsskripte für Dokumentation, Snapshots und Release-Pakete
- `Version/`: lokale Archivstände, wenn du diese weiterhin im Repository behalten willst
- `README.md`, `ANLEITUNG.md`, `DEPLOYMENT.md`, `DOKUMENTATION.md`: technische und fachliche Dokumentation

Empfehlung für saubere Wartung:

- keine produktiven Uploads oder Backup-Dateien im Repository speichern
- das Release-ZIP nicht manuell im Plugin-Ordner pflegen, sondern aus dem Quellstand erzeugen
- Releases in versionsbezogenen Unterordnern wie `release/2.3.62/` ablegen
- immer erst in GitHub committen oder taggen, dann ZIP bauen und auf den Update-Server laden

## GitHub-Nutzung

Empfohlener Ablauf:

1. Entwicklung im Repository
2. optional Tag wie `v2.3.30` setzen
3. Release-ZIP erzeugen
4. ZIP als GitHub-Release-Asset ablegen
5. dieselbe ZIP-Datei auf `wdmin.com` hochladen

Wichtig:

- der eingebaute Updater verwendet aktuell `wdmin.com` als Quelle
- GitHub ist damit zunächst die Quellverwaltung, nicht direkt die WordPress-Update-Quelle
- später kann der Updater auch auf GitHub Releases oder eine API umgestellt werden, falls du die Update-Quelle wechseln willst
- die Entwickler-Landing-Page `index.php` wird separat im Serverordner abgelegt
  und ist nicht Bestandteil des WordPress-Update-ZIP
