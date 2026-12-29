# Contao Google Maps Bundle (MSTUDiO)

DSGVO-konforme Google-Maps-Erweiterung für **Contao 5.7 LTS & Contao 6.x** (`^5.6 || ^6.0`) als direktes Upgrade von `delahaye/dlh_googlemaps` (bestehende Tabellen und Felder bleiben erhalten).

## Features

- **2-Klick-DSGVO-Overlay (ab Werk aktiv):** Lädt die Google Maps API erst nach aktivem Klick (keine Cookies / kein Google-Transfer beim Seitenaufruf; Widerruf per `[data-gmaps-revoke]`).
- **Contao 5.7 & 6.x ready:** Twig-Template (`content_element/dlh_googlemaps.html.twig`), `FragmentTemplate`, Doctrine DBAL, Symfony `AbstractBundle`, externes CSP-konformes JS/CSS ohne Inline-Scripts.
- **Responsive Darstellung:** `width: 100%` mit `max-width` aus den Element-Einstellungen.
- **Alle bekannten Elementtypen:** Marker (mit InfoWindow & Custom Icon), Polylinien, Polygone, Kreise, Rechtecke und KML-Overlay.

## Installation

```bash
composer require mstudio/contao-googlemaps
php vendor/bin/contao-console contao:migrate
php vendor/bin/contao-console cache:clear
```

## Konfiguration (optional)

In `config/config.yaml`:

```yaml
contao_googlemaps:
  require_consent: true         # 2-Klick-DSGVO-Overlay (Standard: true)
  privacy_url: '/datenschutz'   # Link im Overlay
```

Einwilligung widerrufen (z. B. auf der Datenschutzseite):

```html
<button type="button" data-gmaps-revoke>Google-Maps-Einwilligung widerrufen</button>
```

## Migration von `delahaye/dlh_googlemaps`

Das Bundle nutzt weiterhin `tl_dlh_googlemaps_elements` und die bestehenden `dlh_googlemap*`-Felder in `tl_content`. Bestehende Karten und Elemente bleiben beim Umstieg erhalten:

```bash
composer remove delahaye/dlh_googlemaps
composer require mstudio/contao-googlemaps
php vendor/bin/contao-console cache:clear
```

## Lizenz

LGPL-3.0-or-later – Upgrade für Contao 5.7 & 6.x durch [MSTUDiO](https://mstudio.de).
