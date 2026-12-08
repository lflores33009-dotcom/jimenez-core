# Jimenez Scapez Core (WordPress plugin)

Business details, schema markup, meta tags, breadcrumbs, the free-estimate form and the Projects gallery for jimenezscapez.com.

## Updates
WordPress checks this repository for a newer tagged version (for example `v1.0.5`). When one exists, Plugins shows **Update now**.

## Releasing
1. Raise `Version:` in `jimenez-core.php` and `JIMENEZ_CORE_VERSION`.
2. Commit to `main`, then tag the same number: `git tag v1.0.5 && git push origin v1.0.5`.
3. Optionally create a GitHub Release from the tag. Its notes show in the WordPress update screen.

Third-party library in `lib/plugin-update-checker`: Plugin Update Checker by Janis Elsts, MIT license.
