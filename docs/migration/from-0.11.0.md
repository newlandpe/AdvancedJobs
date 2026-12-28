# Migrating from 0.11.0

Add `messages.level_up_money` to your files in `languages/` (or delete the folder if you have not edited it so it is created again). You can copy it from [`resources/languages`](../../resources/languages).

To use level-up rewards, add the optional `level-up-money` and `level-up-commands` options to jobs in `jobs.yml`; see the comments in [`resources/jobs.yml`](../../resources/jobs.yml).

Existing `config.yml` and `jobs.yml` files continue to work without changes.
