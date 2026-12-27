# Migrating from 0.6.0

Stop the server and back up the plugin data folder first.

1. Rename `Settings.yml` to `config.yml`.
2. Rename `Jobs.yml` to `jobs.yml`.
3. Add `menus.quit_title` and `menus.quit_content` to your files in `languages/`. If you have not edited them, delete the folder instead and it will be created again.

`PlayerData.yml` is renamed to `players.yml` automatically. Players keep their progress.

A job with an invalid formula anywhere in a per-level list is now skipped, even if that level is above `max-level`. Check the server log after the first start.
