# Jimenez Scapez Core (WordPress plugin)

Business details, schema markup, meta tags, breadcrumbs, the free-estimate form and the Projects gallery for jimenezscapez.com.

## Updates
WordPress checks the `main` branch of this repository. When the `Version:` line in `jimenez-core.php` is higher than the installed version, Plugins shows **Update now**.

## Releasing
1. Raise `Version:` in `jimenez-core.php` and `JIMENEZ_CORE_VERSION` to the same new number.
2. Commit and push to `main`. No tag is needed.

Third-party library in `lib/plugin-update-checker`: Plugin Update Checker by Janis Elsts, MIT license.
