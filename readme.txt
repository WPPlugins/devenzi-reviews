=== Devenzi Reviews Widget for Google ===
Contributors: devenzi
Tags: google reviews, reviews, rating, testimonials, review widget
Requires at least: 6.3
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show your Google reviews on your site: find your business, design the widget in a live studio, place it as a block or shortcode.

== Description ==

Devenzi Reviews shows the Google reviews of your business on your website. You design the widget in a studio with a live preview – no settings forms – and place it with a block, a shortcode or the Elementor element.

**Free means free**

No account with us, no trial that runs out, no "upgrade" message in front of your visitors, no nagging in your dashboard. Every feature on this page is in the free plugin.

**Four layouts**

* **Carousel** – one row to browse, with arrows, keyboard control and an optional slow autoplay with a pause button.
* **Grid** – all reviews at a glance, each card as tall as its text.
* **List** – one below the other, with room for long reviews.
* **Badge** – your rating and number of reviews, small, in the content or floating in a corner.

**Eight styles**

Classic, Minimal, Speech bubble, Magazine, Glass, Night, Polaroid and Tinted – each one changes the review cards, the rating on top and the badge, works with every layout and follows your colour. Pick one in the studio, then fine-tune colour, cards, corners, shadow and stars.

**Designed in a studio**

* Find your business by name and town, or paste its place id.
* See every change at once on the real widget, on desktop and phone width.
* Pick a colour for buttons and links, light or dark cards or no surface at all, corners, shadow and star colour.
* Choose how many reviews, the minimum rating, the order (as Google sorts, newest, best) and the length of the text.
* Try everything with sample reviews before you connect Google. Sample reviews are always marked as such on the page.

**What Google asks for is built in**

* Each review shows its author with photo, name and a link to their profile.
* A note says how the reviews were chosen and sorted (and filtered, if you filter).
* Reviews translated by Google say so and show the original on click.
* Links to all reviews on Google and to writing a review, and "Google Maps" as the source.

**All your reviews in one list**

See every review your widgets show now in one place – search them and filter by stars, language, place and widget. Hide a single review in a single widget with one click. The widget then tells visitors that the site owner made a selection, as Google and consumer law ask; only the id of a hidden review is kept, never its text.

**Reviews in several languages**

Google sends up to five reviews per request, written in the language you ask for. When you choose your business, the studio tries eight common languages once and switches on those with reviews – with six languages that are 30 different reviews instead of five. It shows how many reviews and how many requests a month that means; switch off any language you do not want. Reviews in another language than the page carry a quiet mark like "FR"; or show only reviews in the language of the page – on multilingual sites, each page gets its own.

**Fast pages**

By default the plugin fetches the reviews once a day in the background and keeps only the latest answer until the next day, so visitors never wait for Google. If an answer comes back empty, the last good one stays. You can switch to "Live with every page view" instead – then nothing is kept, and every view of a page with reviews is a request to Google.

**Fits your theme**

The widget takes the width of its column, uses your theme's fonts and works without JavaScript. JavaScript only adds "Read more" and the carousel controls. No `!important` to fight in your own CSS. Block, shortcode (also in WPBakery, Divi, Beaver Builder and synced patterns) and an Elementor element.

**Privacy (GDPR)**

Show the reviews only after a click or the consent in your cookie banner: rating, name and links appear at once, the reviews with the authors' pictures follow – before that the visitor's browser asks nothing from Google.

**Your choice of reviews, stated openly**

Order them as Google does, newest or best first, or randomly (new every day). Put single reviews first or hide them – the widget then says so, as Google and consumer law ask.

**Get more reviews**

For each business: the link to Google's "write a review" form, a QR code and a small card to print for the counter or the invoice.

= Your own Google API key =

Google gives its reviews to your own API key for the Places API (New). The settings page walks you through creating one in about five minutes and tests it with a free request. Google requires a billing account for the Places API; at the time of writing the first 1,000 requests with reviews each month are free. With the default daily update a widget needs about 30 requests a month per language; a language with fewer than three reviews is asked only once a week (about 4 requests a month), since new reviews rarely come in there.

== Installation ==

1. Install the plugin from Plugins → Add New, or upload the ZIP, and activate it.
2. Open **Reviews** in the admin menu and click **Let's go** – the studio opens with sample reviews.
3. For your real reviews: **Reviews → Settings → Connect Google**, follow the four steps and paste your API key.
4. In the studio, search for your business, choose a layout and a look.
5. Add the block **Devenzi Reviews** to a page, or paste the shortcode from **Embed**, e.g. `[devenzi_reviews id="12"]`.

== Frequently Asked Questions ==

= My business has no shop address. Can I find it? =

Yes. The search also finds businesses that come to their customers (craftsmen, mobile services) and are shown on Google with a service area instead of an address.

= Will the stars show in Google's search results? =

No plugin can promise that honestly: since 2019 Google no longer shows review stars for a business's own reviews of itself on its own website. The plugin therefore adds no such markup.

= Why does Google send only five reviews? =

The Places API returns at most five reviews per request, chosen by Google as the most relevant. Each additional language brings up to five other reviews written in that language. The studio finds the languages your business has reviews in by itself.

= Why is my newest review missing? =

Google picks the five reviews per language it finds most relevant, not the newest, and the Places API offers no way to ask for the newest ones. A new review shows once Google counts it among those five, usually in its language. The rating and the number of reviews come straight from Google and follow with the next daily update – or at once with "Update now".

= Can it show the owner's replies or photos from the reviews? =

Not yet: the Places API sends neither. Only the Business Profile API, which the owner of the business signs in to, does.

= Does the plugin store the reviews? =

By default it keeps the latest answer from Google for one day and replaces it on the next update; it never builds up an archive of old reviews. Google's terms for the Places API allow keeping only the place id. If you want to follow that strictly, choose **Live with every page view** under Reviews → Settings – then nothing is kept and every page view is a request to Google, which can cost money once you pass the free requests.

= Is it GDPR-friendly? =

The reviews come with the authors' profile pictures, which the visitor's browser loads from Google's servers – Google then sees the visitor's IP address. Under Settings → Privacy you can show the reviews only after a click: rating, name and links show at once, the reviews with the pictures follow after "Show the reviews" or the consent in your cookie banner (category "marketing" of the WP Consent API, e.g. Complianz; other banners can call `devenziReviews.consent()`). Google requires the pictures with every review, so the plugin waits for consent instead of leaving them out.

= Can I use a different layout in one place? =

Yes. The block has a "Layout here" setting, and the shortcode takes `layout="carousel|grid|list|badge"`, e.g. `[devenzi_reviews id="12" layout="badge"]`.

= Can I hide a single review? =

Yes – under Reviews → All reviews, or in the studio by clicking the review. It is hidden only in that widget. As long as a review is hidden, the widget shows "Selected by the site owner" next to the note on how the reviews were chosen.

= What happens when I delete the plugin? =

Kept reviews and scheduled updates are always removed. Your widgets, the API key and the settings stay unless you switch on "Delete widgets and settings too" under Reviews → Settings.

== External services ==

This plugin connects to the **Google Places API (New)** at `https://places.googleapis.com/` to find your business and to load its rating and reviews. Nothing is sent before you enter your own API key in the settings.

* **When you search in the studio:** the search text you type and the site language, together with your API key.
* **When you test your key:** a request for the id of one fixed example place (Google's office in Sydney), with your API key.
* **When reviews are loaded:** the place id of your business, the language codes you chose (one request per language) and your API key. This happens once a day in the background (default; a language with fewer than three reviews once a week) or, if you choose "Live", on every view of a page that shows the widget. The studio also loads them when you open a widget or change the business or the languages. When you choose a business, the studio asks once in eight common languages (eight requests) to find the ones with reviews.

Google answers with the name, address, rating, number of reviews, links to Google Maps and up to five reviews per language, including the reviewers' names, profile links and profile photos – and, where Google offers it, its own AI summary of the reviews.

The reviewers' profile photos are shown as images that your visitors' browsers load from Google (`lh3.googleusercontent.com`). Links to Google Maps (all reviews, write a review, the reviewers' profiles) only open when a visitor clicks them.

* Google Maps Platform Terms of Service: https://cloud.google.com/maps-platform/terms
* Google Maps Platform Service Specific Terms: https://cloud.google.com/maps-platform/terms/maps-service-terms
* Google Privacy Policy: https://policies.google.com/privacy

== Screenshots ==

1. The studio: the real widget on the left, the settings on the right. Choosing the business found its languages by itself, with the number of reviews in each and the requests a month.
2. Grid: all reviews at a glance.
3. List: one below the other, with room for long reviews.
4. Badge: the rating, small – in the content or floating in a corner.
5. Eight styles, each shown on your own reviews – then fine-tune colour, cards, corners, shadow and stars.
6. Edit where it stands: click a review in the preview – put it first, hide it, change the text length.
7. On the page: block, shortcode and badge. Reviews in another language than the page carry a quiet mark (DE, IT).
8. Privacy: the reviews with the authors' pictures follow after a click or the consent in your cookie banner.
9. Get more reviews: the link to Google's "write a review" form, a QR code and a card to print.
10. Connect Google in four steps, with a free test of your key; privacy and the other settings below.

== Changelog ==

= 1.3.0 =
* Privacy: show the reviews only after a click or the consent in your cookie banner (WP Consent API). Rating, name and links show at once; nothing is loaded from Google's servers before.
* The search finds businesses without a shop address (service area businesses).
* "Update now": in the overview for all widgets, in the studio for one.
* Elementor element "Devenzi Reviews".
* Order "Random", new every day; put single reviews first (the widget says so).
* Get more reviews: link, QR code and a printable card for Google's "write a review" form.
* Cleaner CSS: no `!important` left except where visitors ask for reduced motion. Checked on multisite.
* Fixed: a carousel with reviews in another language than the page could make the page wider than the window (since 1.2.0).
* "2 weeks ago" now always in the language of the page – Google writes it in the language a review was fetched in.
* A new widget shows up to ten example reviews instead of three.
* Clear messages for a key limited to websites and for a key pasted incompletely.
* Better for keyboards and screen readers: a stronger focus ring, and the carousel has a name.

= 1.2.2 =
* New name: Devenzi Reviews Widget for Google. Devenzi is not affiliated with Google; the plugin shows reviews from Google through your own API key.
* Deleting a widget now checks the right to delete it (not only to edit it); hiding a review needs an existing widget.

= 1.2.1 =
* Fewer requests: a language that brought fewer than three reviews is updated once a week instead of every day (about 4 instead of 30 requests a month). The others stay daily; "Live" is unchanged.
* The studio and the overview count requests that way and say which languages are updated weekly, and why. Widgets showing the same place in the same languages count once.

= 1.2.0 =
* Languages found by themselves: choosing a business tries eight common languages once and switches on those with reviews, with the number of reviews per language and the requests a month. Up to eight languages per widget (was four).
* Reviews in another language than the page carry a quiet language mark (like "FR"), read out as the language's name. Or choose "Page language only" – on multilingual sites each page shows the reviews in its own language.

= 1.1.0 =
* All reviews: every review your widgets show, with search and filters for stars, language, place and widget.
* Hide single reviews per widget – in the list or in the studio. The widget then says "Selected by the site owner"; only the review's id is kept.
* Google's own AI summary of the reviews ("Summarized with Gemini") above the reviews, as soon as Google sends one for your place – with Google's note and a link to report it. Can be switched off.

= 1.0.0 =
* First public version.
* Studio with live preview: find your business, pick a layout and a style, fine-tune it – or click a part of the preview and change it right there.
* Four layouts: carousel, grid, list and badge (in the content or floating in a corner).
* Eight styles: Classic, Minimal, Speech bubble, Magazine, Glass, Night, Polaroid and Tinted.
* Everything Google asks for: author with photo, name and link, a note on how the reviews were chosen, translations marked with the original, "Google Maps" as the source.
* Google Places API (New) with your own key, guided set-up and a free key test; updates once a day (default) or live with every page view.
* Block and shortcode, overview with numbers and what needs attention, help, moving to another site, "Undo" after deleting.
* English and German (informal and formal).
