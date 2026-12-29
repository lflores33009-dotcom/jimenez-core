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

## Town, county and service pages (1.2.0)
`includes/area-pages.php` holds the text for Gloucester County, Mullica Hill, Washington Township, Swedesboro and Woolwich, Vineland and Bridgeton, plus two new service pages, Retaining walls and Paver driveways. On the first admin page load after the update it publishes the three new pages and rewrites the five town pages, but only while a town page still holds the "[Vicente to confirm]" note; a page someone has already finished by hand is left alone. The old text stays under Revisions. Facts used, with sources: Gloucester County 302,294 people and 24 towns, Woodbury county seat founded 1683 (U.S. Census 2020, county site); Mullica Hill 4,698 and Harrison Township 13,641 (Census 2020), Historic Preservation Commission review with 45 days to report (Harrison Township code); Washington Township 48,677 on about 21 square miles (Census 2020), zoning office at 523 Egg Harbor Road, Sewell, tree permit (township site); Woolwich nearly tripled 2000-2007 (NJ Department of Agriculture, 2008) and 13,839 in 2023 (Census estimate), hand-drawn patio on the survey (Woolwich code); Vineland about 69 square miles, zoning checklist and 10-business-day decision (city zoning checklist); Bridgeton Historic District, about 2,000 buildings (National Register); NJ One Call 811, 3 to 10 business days (NJ One Call). Pages get their own search title, description and Service schema, and are listed in llms.txt.

## Spanish page
1.1.0 creates a **draft** page at /es/ ("Paisajismo y patios en Bridgeton, NJ") with a Spanish estimate form. Read it, then publish. Once published, the home page and /es/ point to each other (hreflang) and llms.txt lists it. Spanish leads say "(en español)" in the email subject, and the customer's auto-reply is in Spanish.

## Lead source
Each lead records where the visitor first came from (for example `google / organic / gbp (landed on /es/)`) and the page the form was sent from. Tag the Google profile's website link with `?utm_source=google&utm_medium=organic&utm_campaign=gbp` so those leads are easy to spot.

## One-time repairs
`includes/repairs.php` fixes known wrong values once after an update (1.0.9: the Pennsville and Pittsgrove landscape design search text, and the sprinkler page's "do not index" setting; 1.1.0: the Spanish draft; 1.2.0: the town, county and service pages above, the Gloucester County link on Service areas, and "irrigation" on the sprinkler page). It only changes a page that still holds the old value.

## 1.3.0: settings screen, search fixes, IndexNow
- **Settings > Jimenez Scapez** (no code needed): paste the Google profile link, the "write a review" link, other profiles (one per line) and the HIC number. They add to the values in `includes/business.php`. Only https links are kept.
- Site name: if the site title (or Yoast's site name) is empty or still "jimenezscapez", it becomes "Jimenez Scapez" once. Yoast's WebSite and Organization schema and the share title use the business name.
- Hidden pages: a page under a hidden or gated parent is hidden too (fixes the Woodstown paver page), with noindex in Yoast and out of both sitemaps. Categories with fewer than 3 posts get noindex and leave the sitemap.
- Shorter search titles for Blog, Swedesboro, Washington Township, Gloucester County and Sprinklers, changed only where the old title is still stored.
- IndexNow: Bing and other engines are told when a page is published or changed (key file at `/<key>.txt`). It is off on test sites. After the update it sends every public page once.
- New services in the business data: Retaining walls and Paver driveways (also in the estimate form, in English and Spanish).

## 1.3.1: wording and links on existing pages
- Gloucester County page: title, heading and first line say "patio contractor", the search Google is already testing it for.
- Swedesboro and Woolwich page: a fire pit section, one question and one "before you build" step.
- Home, Hardscaping, Water and fire features and the Cost guide link to Retaining walls, Paver driveways, Gloucester County and Swedesboro.
- On service pages, a link to a town page still hidden from search goes to that town's main page, if that one is visible. It switches back by itself once a project opens the town page.
- The changes are in `includes/page-wording.php`. Each runs only where the old text is still on the page.

## 1.3.2: closing sections
- Every service, town and county page ends with a heading that names the result in the words people search ("Transform your backyard with a new paver patio"), what happens next, and one gold button ("Transform my backyard"). Edit the words on the page itself; the theme's phone button at the top copies the last estimate button.
- Service pages get a "Get my price in writing" button right after the cost section.
- County cards on the home page and Service areas are all links. Salem and Burlington have no page yet, so they lead to their card on Service areas, and from there to the form.
- The words are in `includes/closing.php`. They apply only where the old closing is still on the page.

## 1.3.3: words from Search Console
- Search Console (Nov 22 to Dec 20, 2026) shows Google already tests the site for "patio installer", "patio contractor", outdoor living in Woolwich, and deck repair. The Gloucester County, Swedesboro and Woolwich, Decks, Hardscaping and Bridgeton pages now use those words. See `jimenez_search_wording()`.
- `/about-2/`, an old address still in Google, goes to About.

## 1.3.7: paver patio page

New /services/paver-patios/. Town x service pages with no project yet send visitors to the town page. More links to About, FAQ, retaining walls and driveways. Yard photo wording on the form.

## 1.3.6: home page search words

Heading, first paragraph, patio contractor section, decks card, two FAQs, search title and description. Changes apply only where the old text is still there.

## 1.3.5: "we"
- Pages, search descriptions, the form, its emails and the Spanish page say "we" instead of the owner's first name (`we-voice.php`). His name stays on About and the blog byline.
- 1.3.4 (tree removal) was never released.

## 1.3.8: South Jersey on the home page
- The home page headline, intro, section headings, two FAQs, search title and description say South Jersey instead of Bridgeton. The Bridgeton page and the town lists are unchanged.

## 1.3.9
- A single project photo now shows in the page's photo spot. Before, the top banner reserved it and then didn't show it.

## Releasing
1. Raise `Version:` in `jimenez-core.php` and `JIMENEZ_CORE_VERSION` to the same new number.
2. Commit and push to `main`. No tag is needed.

Third-party library in `lib/plugin-update-checker`: Plugin Update Checker by Janis Elsts, MIT license.

## 1.3.10

- The estimate form no longer fails on pages saved for more than a day. The expiring code is gone; the hidden field and the 3-second check still stop simple bots.
- If a send fails, the visitor's answers are put back (this browser tab only, cleared after a successful send).

## 1.3.11

- Google and Facebook links in the footer and on the contact page, and in the business data Google reads. Change them under Settings > Jimenez Scapez.
- The Google review link is filled in, so /review and /resena go straight to it.
- A customer's Google review shows under the estimate form.
