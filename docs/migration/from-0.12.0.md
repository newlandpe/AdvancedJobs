# Migrating from 0.12.0

Rename the top-level `menus` section to `forms` in your files in `languages/`, and add the new payout and level-up bonus keys (`forms.job_payout`, `forms.job_payout_range`, `forms.job_level_up_money`, `messages.info_payout`, `messages.info_payout_range`, and `messages.info_level_up_money`) — or delete the `languages/` folder if you have not edited it so it is created again. You can copy them from [`resources/languages`](../../resources/languages).

Existing `config.yml` and `jobs.yml` files continue to work without changes.
