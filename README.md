# Jimenez Scapez Core (WordPress plugin)

Business details, schema markup, meta tags, breadcrumbs, the free-estimate form and the Projects gallery for jimenezscapez.com.

## Updates
WordPress checks the `main` branch of this repository. When the `Version:` line in `jimenez-core.php` is higher than the installed version, Plugins shows **Update now**.

## Google profile and other listings
In `includes/business.php`, fill in `profile_url` (the Google Maps link to the business) and, if wanted, `same_as` (Facebook, Instagram, BBB). The schema then carries `hasMap` and `sameAs`. They stay out of the page until filled in. Do not add a star rating to the schema from the site's own reviews: Google ignores it for a business's own site.

## Reviews, license number and the review link
Also in `includes/business.php`:
- `reviews`: real Google reviews, copied word for word with the customer's OK, as `array( 'text' => '...', 'name' => 'Maria G.', 'town' => 'Vineland' )`. The first one shows under the estimate form.
- `hic`: the NJ Home Improvement Contractor number. It shows under the form and in llms.txt.
- `review_url`: the "write a review" link from the Google profile. Then jimenezscapez.com/review (and /resena) sends customers straight to it. Ask every customer the same way; never only the happy ones.

## Town pages wait for a project
A town + service page (for example Pavers in Vineland) is kept out of Google ("noindex" and out of the sitemaps) until a published Project lists that town. Publish a project with real photos from that town and its pages turn on by themselves. Pages marked by hand with `_jimenez_noindex` stay off. To switch the gate off, add `add_filter( 'jimenez_gate_town_pages', '__return_false' );`.

## Spanish page
1.1.0 creates a **draft** page at /es/ ("Paisajismo y patios en Bridgeton, NJ") with a Spanish estimate form. Read it, then publish. Once published, the home page and /es/ point to each other (hreflang) and llms.txt lists it. Spanish leads say "(en español)" in the email subject, and the customer's auto-reply is in Spanish.

## Lead source
Each lead records where the visitor first came from (for example `google / organic / gbp (landed on /es/)`) and the page the form was sent from. Tag the Google profile's website link with `?utm_source=google&utm_medium=organic&utm_campaign=gbp` so those leads are easy to spot.

## One-time repairs
`includes/repairs.php` fixes known wrong values once after an update (1.0.9: the Pennsville and Pittsgrove landscape design search text, and the sprinkler page's "do not index" setting; 1.1.0: the Spanish draft). It only changes a page that still holds the old wrong value, and never publishes anything.

## Releasing
1. Raise `Version:` in `jimenez-core.php` and `JIMENEZ_CORE_VERSION` to the same new number.
2. Commit and push to `main`. No tag is needed.

Third-party library in `lib/plugin-update-checker`: Plugin Update Checker by Janis Elsts, MIT license.
