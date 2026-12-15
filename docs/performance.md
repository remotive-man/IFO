# Performance deployment and verification

This release targets the mobile PageSpeed findings from 15 December 2026. It is based on the 1.15.1 fork, not the newer 1.23.2 upstream. Do not replace a newer production theme with an older fork without reconciling the branches.

## Deploy safely

1. Back up the database and files. Deploy to staging with the same plugins, server and theme settings as production.
2. Activate or update IFO, then visit the WordPress dashboard as an administrator. Responsive WebP variants are generated once per release in uploads/ifo-responsive-VERSION. WordPress must have GD or Imagick with WebP support and writable uploads. Visitors never trigger resizing. Original images are retained.
3. If generation failed or files were removed, run:
   
       wp eval 'print_r( ifo_generate_responsive_assets() );'

   The expected widths are 480/768/1024 for portrait, 240/360 for cutout and 128/256/384 for logo. Inspect the output and verify the URLs return 200.
4. Regenerate missing image sizes for existing Media Library attachments from WP-CLI after taking a backup:

       wp media regenerate --only-missing --yes

   For a large library, use selected attachment IDs or run in batches. New imports generate these sizes automatically. No reimport of books or original text is necessary.
5. Check Appearance > IFO Options > Performance. Responsive images, minified CSS and homepage font preload are enabled by default. Disable individual optimisations if staging reveals a regression. The existing default biography link migrates on read; custom labels and URLs are preserved.
6. After CSS edits, run:

       node tools/minify-css.js
       node tools/minify-css.js --check

   Commit both source and generated CSS. The editor uses the readable source. The frontend falls back to the source if the minified file is missing. Splitting the shared stylesheet into template bundles requires visual coverage of custom FSE templates; do not blindly purge rules Lighthouse marks unused on one URL.

## Apache/cPanel

See apache-performance.conf.example for a conservative static asset policy. Have the host review before adding it above the WordPress block in the site's .htaccess, or apply equivalent virtual-host rules. Do not overwrite existing security, redirects, error handling or cache rules. HTTP/2 is a virtual-host/server setting (mod_http2 with supported TLS and MPM), not a theme option. Enable HTTP/3 only where supported.

Check actual response headers and negotiated protocol using curl with HTTP/2 support. Verify gzip/Brotli on HTML and CSS, appropriate cache headers on theme assets, and no public caching of authenticated, contact, preview, error or maintenance responses. Use server-level page caching with invalidation and exclusions, not unconditional caching of PHP output. Profile TTFB, PHP OPcache and database performance separately.

## Tracking and ARD

Compare the two Google tag IDs in the report with Site Kit, analytics and tag-manager settings. Confirm pageviews are counted once, consent and AdSense continue to work, and no required scripts are removed. The theme cannot safely deduplicate tags inserted by independent plugins without knowing their configuration.

ARD describes genuine agentic services, not ordinary pages. Check the live response to /.well-known/ard.json, /robots.txt and any rel="ard" or legacy discovery links. If no agentic service is offered, remove erroneous discovery signals and return an honest 404 rather than inventing an MCP endpoint or empty marketing manifest. If a real service exists, validate its manifest against https://agenticresourcediscovery.org/spec/ and rerun the Lighthouse audit.

## Acceptance checklist

- Compare mobile and desktop screenshots of the homepage, books, chapters, archives, Arabic content, footer, navigation, contact form, login and editor. Check smoke and cutout portraits and custom uploaded logos/portraits.
- Inspect srcset, sizes, currentSrc, intrinsic dimensions and network status on mobile and desktop. Ensure no duplicate font/image requests and that the main portrait is not lazy-loaded.
- Confirm all scholarly text, translations, author credits, links, schema, canonical URLs and Rank Math integration are unchanged.
- Run PHP lint, PHPCS, JavaScript syntax checks and the disposable WordPress smoke test. Run at least three mobile and desktop Lighthouse measurements on staging and compare medians after cold and warm loads. Target mobile performance 90+, LCP <= 2.5s and SEO 100, without claiming these before measurement.
