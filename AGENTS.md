# Project rules

- The site is plain PHP (7.4+ compatible syntax), no framework, no Composer, no build step; every page is a `.php` file at the project root. Why: the owner deploys it on an aaPanel server via GitHub and chose pure PHP over a JS stack.
- Pages use query-string URLs (`urun.php?id=…`) and must work without rewrite rules. Why: aaPanel sites usually run on Nginx, where `.htaccess` is ignored.
- Files under `includes/` and `storage/` must be harmless when requested directly (PHP guard or `<?php exit; ?>` first line). Why: no server-level deny rules can be assumed.
- Products come from XML feeds listed in `includes/config.php` and are cached in `storage/cache/`; add a brand by adding a feed there. Why: the owner will add more brands later.
- Static images live in `assets/img/` as real files, not Lovable CDN pointers. Why: the site is served from the owner's own server.
