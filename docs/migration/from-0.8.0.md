# Migrating from 0.8.0

Add the following keys to your files in `languages/` (or delete the folder if you have not edited it so it is created again):

- `menus.list_content`
- `messages.usage_no_forms`
- `messages.migrate_no_permission`, `messages.migrate_usage`, `messages.migrate_same`, `messages.migrate_unknown`, `messages.migrate_done`, `messages.migrate_failed`

If you want the updated pixel-font active indicators, also update `menus.list_active` and `messages.list_entry_active`. You can copy all keys from [`resources/languages`](../../resources/languages).

Existing `config.yml` files continue to work without changes. To configure the new options, copy `interface-mode`, `reset-on-quit`, `button-icons.active` and `storage` from [`resources/config.yml`](../../resources/config.yml).

Any previously saved empty job entries in `players.yml` are pruned automatically on load and save.
