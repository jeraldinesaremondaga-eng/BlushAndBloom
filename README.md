# Blush and Bloom

PHP 8.1+ with the `pdo_sqlite` extension, plus Bun for the frontend build.

```
bun install
bun run build
ADMIN_PASSWORD=choose-a-password bun run serve
```

Open http://localhost:8000. The admin page is at /admin (any username, the password above; defaults to `bloom` when unset).

The SQLite file is created in `storage/` on first request. Bootstrap, GSAP and the fonts are bundled from `node_modules` into `public/assets/main.css` and `main.js`.

Run `bun run start` to watch assets and serve PHP together; it opens the browser for you.

If you see `could not find driver`, enable `extension=pdo_sqlite` and `extension=sqlite3` in php.ini (`php --ini` shows its location; on Windows also set `extension_dir = "ext"`), then restart.

## Changing things

- **Products** (names, prices, descriptions, photos): edit `database/seed.sql` and restart the shop. Photos are web addresses, so any image link works.
- **Shop settings** (email, hours, shipping prices, free-shipping amount, sections): edit `src/config.php`.
- **Admin page**: go to `/admin` (for example http://localhost:8000/admin). Any username, and the password is in the `.env` file. There is no link to it on the public site.
