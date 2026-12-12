# Jimenez Scapez Core (WordPress plugin)

Business details, schema markup, meta tags, breadcrumbs, the free-estimate form and the Projects gallery for jimenezscapez.com.

## Updates
WordPress checks the `main` branch of this repository. When the `Version:` line in `jimenez-core.php` is higher than the installed version, Plugins shows **Update now**.

## Google profile and other listings
In `includes/business.php`, fill in `profile_url` (the Google Maps link to the business) and, if wanted, `same_as` (Facebook, Instagram, BBB). The schema then carries `hasMap` and `sameAs`. They stay out of the page until filled in. Do not add a star rating to the schema from the site's own reviews: Google ignores it for a business's own site.

## One-time repairs
`includes/repairs.php` fixes known wrong values once after an update (1.0.9: the Pennsville and Pittsgrove landscape design search text, and the sprinkler page's "do not index" setting). It only changes a page that still holds the old wrong value.

## Releasing
1. Raise `Version:` in `jimenez-core.php` and `JIMENEZ_CORE_VERSION` to the same new number.
2. Commit and push to `main`. No tag is needed.

Third-party library in `lib/plugin-update-checker`: Plugin Update Checker by Janis Elsts, MIT license.
