# Migrating from 0.9.0

Add `scorehud.none` to your files in `languages/` (or delete the folder if you have not edited it so it is created again).

If you want the clearer bonus percentage wording, also update `messages.info` and `menus.job_content` (`(bonus +%multiplier%%)` / `(бонус +%multiplier%%)`). You can copy all keys from [`resources/languages`](../../resources/languages).

Existing `config.yml` files continue to work without changes. To configure direct single-job forms, copy `direct-active-job-form` from [`resources/config.yml`](../../resources/config.yml).
