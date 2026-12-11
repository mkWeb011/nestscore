=== NestScore ===
Contributors: markosticdev
Tags: real estate, property, listings, map, location
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show buyers what is around every listing: a 0–100 location score, the nearest schools, transport, shops and doctors with walking times, and a map.

== Description ==

Buyers ask the same questions about every flat and house: *How far is the school? Is there a bus stop? A shop? A doctor?* NestScore answers them on the listing page, automatically.

When you save a listing with an address, NestScore:

1. finds it on the map (OpenStreetMap Nominatim),
2. finds the places around it in ten categories: schools, kindergartens, public transport, shops, pharmacies, doctors and clinics, parks, playgrounds, cafés and restaurants, gyms and sports,
3. calculates walking times to the nearest places,
4. turns this into a **location score from 0 to 100** with a grade A–E.

Everything is shown with three blocks (and shortcodes for page builders):

* **Location score** – the score, the grade and, for every category, the nearest place and how many minutes away it is on foot.
* **Property map** – the listing and the places around it, with a legend to switch categories on and off. Or a map of all your listings.
* **Property search** – filters for city, type, purpose, price and rooms, with results that update without reloading the page (and still work without JavaScript).

= Built for agencies =

* Its own **Properties** post type with price, area, rooms, floor and address fields in the editor sidebar.
* A **Real Estate Agent** role that can manage listings and nothing else.
* **AI descriptions (optional):** write a listing description in Serbian, English or German from the listing's facts, using the AI provider you connected to WordPress (WordPress AI Client). Facts only: the prompt forbids inventing anything.
* **WP-CLI:** `wp nestscore enrich`, `wp nestscore describe`, `wp nestscore stats`.
* **REST API:** `/wp-json/nestscore/v1/properties`.
* Free, open data: no paid map key needed. Walking times are straight-line estimates by default; add a free openrouteservice.org key for real walking routes.

= Privacy first =

Your site sends nothing to any outside service until you switch **Location services** on in *Properties › Settings*. The only exception is the map block: when you place a map on a page, visitors' browsers load the map background images from the tile server set in the settings (OpenStreetMap by default). See "External services" below for exactly what is sent where.

= Theme listings and more =

NestScore Pro adds location scores to listings of Houzez, RealHomes, WP Residence and Estatik, profiles for different buyers (family, student, senior, commuter), "how far can I walk in 15 minutes" areas, travel time to work, a 3D view with sun and shadows, listing comparison and e-mail alerts. This free plugin is complete on its own and never locks its features.

== Installation ==

1. Install and activate the plugin.
2. Go to **Properties › Settings**, read what each service receives and tick **Allow NestScore to use external location services**.
3. Optional: paste a free openrouteservice.org API key for real walking times.
4. Add a property with a street and a city and save it. The location score appears after a few seconds (a background job does the work, so saving stays fast).
5. Add the **Location score** and **Property map** blocks to your listing template, or use `[nestscore_score]` and `[nestscore_map]`.

== Frequently Asked Questions ==

= Do I need a Google Maps key? =

No. Maps, places and geocoding use OpenStreetMap data. You can change the map tile server in the settings.

= How accurate are the walking times? =

Without a routing key, NestScore multiplies the straight-line distance by 1.3 (streets are rarely straight) and assumes 4.8 km/h. These times are marked with "~". With an openrouteservice.org key, NestScore uses real footpaths.

= How is the score calculated? =

For each category, a place within an ideal walking time (for example 4 minutes to a stop, 8 minutes to a school) earns full points, falling to zero 15 minutes later. Having several places nearby adds a little more. The total is a weighted average of the ten categories.

= The score is missing. Why? =

Check that location services are on, that the listing has a street and a city, and that WP-Cron runs on your site. You can also click "Refresh location & score" in the editor sidebar, or run `wp nestscore enrich --stale`.

= Can I use it with my real estate theme? =

The free plugin works with its own Properties post type. NestScore Pro reads listings of Houzez, RealHomes, WP Residence and Estatik directly.

= Is the location data kept up to date? =

Yes. Scores older than the number of days set in the settings (30 by default) are refreshed in small daily batches.

== External services ==

NestScore connects to the services below **only after you enable "Location services" in Properties › Settings**. Results are cached in your database, so each listing is looked up again only when its address changes or its data is older than your refresh setting.

= OpenStreetMap Nominatim (geocoding) =

Finds the map position of a listing's address.
Sent when a listing is saved or refreshed: the street, city and your country code, plus a User-Agent with your site URL and contact e-mail (required by the service's usage policy).
Service: https://nominatim.openstreetmap.org – [Usage policy](https://operations.osmfoundation.org/policies/nominatim/), [Privacy policy](https://osmfoundation.org/wiki/Privacy_Policy).

= Overpass API (places nearby) =

Finds schools, stops, shops and other places around a listing.
Sent when a listing is saved or refreshed: the listing's coordinates and the search radius.
Service: https://overpass-api.de – [About and usage](https://dev.overpass-api.de/overpass-doc/en/preface/commons.html).

= openrouteservice (walking times, optional) =

Calculates real walking times. Used only if you enter your own API key.
Sent when a listing is saved or refreshed: the coordinates of the listing and of the nearest places, and your API key.
Service: https://openrouteservice.org, operated by HeiGIT gGmbH. Its terms of service and privacy policy are shown when you create your key at https://account.heigit.org.

= Map tiles =

Visitors' browsers load the map background images from the tile server set in the settings (by default the OpenStreetMap tile server). The server receives the visitor's IP address and the map area being viewed, like any image request.
Default service: https://tile.openstreetmap.org – [Tile usage policy](https://operations.osmfoundation.org/policies/tiles/), [Privacy policy](https://osmfoundation.org/wiki/Privacy_Policy).

= WordPress AI Client (optional) =

When an editor clicks "Generate description", the listing's facts (type, size, price, city, features, nearby places) are sent to the AI provider the site owner connected in WordPress. NestScore itself does not contact any AI service.

== Screenshots ==

1. Location score: grade, total and the nearest place of every category with walking time.
2. Property map with nearby places and a category legend.

== Changelog ==

= 1.0.0 =
* First public release.
* Location score with ten categories, nearest places and walking times.
* Built-in map engine (no third-party scripts), nearby places layer with legend.
* Optional real walking times with openrouteservice.
* Shortcodes `[nestscore_score]` and `[nestscore_map]`.
* Explicit opt-in for all external services.

== Upgrade Notice ==

= 1.0.0 =
First public release.
