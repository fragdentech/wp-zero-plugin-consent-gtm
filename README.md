# wp-zero-plugin-consent-gtm

Ultra-lightweight **Zero-Plugin GDPR / German TDDDG § 25 Cookie Consent Banner + Google Consent Mode v2 GTM loader** for WordPress (~120 lines of PHP/CSS/Vanilla JS, 0 external dependencies, 0 CLS).

> **Companion Zero-Plugin WordPress SEO guides:**
> - English: [Zero-Plugin WordPress SEO: Meta Tags & Core Web Vitals](https://fragdentech.de/en/zero-plugin-wordpress-seo-meta-tags-core-web-vitals/)
> - English: [Multilingual WordPress SEO Without Plugins: Meta & hreflang](https://fragdentech.de/en/multilingual-wordpress-seo-meta-og-locale-without-plugin/)
> - Deutsch: [WordPress-SEO ohne Plugin: Meta-Tags & Core Web Vitals](https://fragdentech.de/wordpress-seo-ohne-plugin-core-web-vitals-php/)

## Features

- **Strict Prior Opt-In:** Never loads `googletagmanager.com` (and sends no `dns-prefetch`) until the visitor clicks **Accept**.
- **Google Consent Mode v2 Defaults:** Sets `ad_storage`, `ad_user_data`, `ad_personalization`, and `analytics_storage` to `'denied'` by default, upgrading `analytics_storage` to `'granted'` only on explicit consent.
- **No Dark Patterns:** Equally prominent **Reject all / Ablehnen** and **Accept / Akzeptieren** buttons + direct privacy policy link.
- **Revoke Anytime (GDPR Art. 7(3)):** Exposes `window.ftOpenCookieSettings()` and wires any element with `data-ft-cookie-settings` to reopen the banner and clear `_ga*` cookies on rejection.
- **Core Web Vitals Safe:** Fixed overlay hidden by default (`CLS = 0`) and delayed GTM loading on interaction/idle once consent is stored (`180`-day TTL in `localStorage`).

## Installation

1. Define your GTM container ID in `wp-config.php`:
   ```php
   define( 'FRAGDENTECH_GTM_ID', 'GTM-XXXXXXX' );
   ```
2. Drop `consent-gtm.php` into `wp-content/mu-plugins/consent-gtm.php` (or require it in `functions.php`).
3. Add a reopen link in your `footer.php`:
   ```html
   <a href="#cookie-settings" data-ft-cookie-settings>Cookie settings</a>
   ```

## License

MIT — © Oleksii Kulakov ([fragdentech.de](https://fragdentech.de))
