# New Hindu UPM website (preview)

The redesigned public pages, served at `/new/` while they are reviewed. The old
pages, the poster email flow (`process_inbox.php`, `pendingActivities.php`) and
X posting are not touched.

- `inc/boot.php` — language choice (`?lang=ta|en|hi`, remembered in a cookie; Tamil by default, English for browsers with a non-Indian English locale), `t()` for text, the shared header, menu and footer.
- `lang/ta.php`, `lang/en.php`, `lang/hi.php` — all page text. Change wording here; a missing key falls back to English.
- `inc/activities.php` — published activities from `spiritual_activities`, grouped by date, with the Tamil calendar date.
- `assets/` — one stylesheet (blue #162B75, saffron, gold), a small menu script, WebP images.

- `activities.php` — the public archive (filters by type, district, month, and search); `activity.php?id=N` — one activity, shareable.
- Poster thumbnails (`/poster_thumb.php`) are made when an approver publishes, and on first view for older posters, in `images/uploads/thumbs/`.

Local preview: put database settings in `config.local.php` (see `config.example.php`), then

    php -S 127.0.0.1:8099    # open http://127.0.0.1:8099/new/
