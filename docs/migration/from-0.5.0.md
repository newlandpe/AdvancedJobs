# Migrating from 0.5.0

1. Back up `PlayerData.yml`. The plugin renames it to `players.yml` on startup.
2. Delete the old `Jobs.yml` and `languages/` folder in the plugin data folder so the new ones are created.

Players keep their joined job, but its progress starts from level 0.
