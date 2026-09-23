=== Projecten Wereldbol ===
Requires at least: 6.0
Requires PHP: 7.4
License: GPL-2.0-or-later

Een draaiende wereldbol met projectlocaties voor het Bricks-thema (werkt ook als shortcode).

== Gebruik ==

1. Upload de map (of de zip) naar wp-content/plugins en activeer "Projecten Wereldbol".
2. In het WordPress-menu staat nu "Wereldbol". Voeg per project een plek toe:
   - Titel en tekst = wat bezoekers naast de wereldbol zien.
   - Klik op de kleine wereldbol in het blok "Locatie op de wereldbol" om de plek aan te wijzen,
     of plak coördinaten uit Google Maps (bijv. 52.3676, 4.9041).
   - Optioneel: plaatsnaam, link en uitgelichte afbeelding.
   - Met "Volgorde" (paginakenmerken) bepaal je de volgorde van vorige/volgende.
3. Sleep in Bricks het element "Projecten wereldbol" (categorie Algemeen) in een sectie.
   Kleuren, stijl (stippen of gevuld land), draaisnelheid, paneelpositie en typografie
   stel je in bij het element.

Zonder Bricks: gebruik de shortcode
[projecten_wereldbol stijl="dots" paneel="right" ids="12,15" draaien="1" snelheid="6"]

== Gedrag ==

* De wereldbol draait vanzelf en stopt zodra je hem vastpakt of met de muis op een puntje staat.
  Na loslaten draait hij na een instelbare pauze weer verder.
* Klik op een puntje: de bol draait het project naar voren en het paneel toont titel, tekst,
  afbeelding en link. Sluiten met het kruisje of Escape.
* Puntjes zijn met het toetsenbord bereikbaar; bij "verminderde beweging" draait hij niet vanzelf.
* Op mobiel staat het paneel onder de wereldbol.

== Ontwikkelaars ==

* Filter `pwb_projects` om de lijst met projecten aan te passen.
* Events `pwb:open` en `pwb:close` op het .pwb-element (detail.id = bericht-ID).
* CSS-variabelen: --pwb-ocean, --pwb-land, --pwb-marker, --pwb-active, --pwb-glow, --pwb-globe-width.

== Licenties van meegeleverde onderdelen ==

* d3-array en d3-geo (ISC) – https://d3js.org
* Kaartdata: Natural Earth (publiek domein) via world-atlas (ISC).
  De kaartdata is opnieuw te bouwen met de scripts in /tools van de repository.
