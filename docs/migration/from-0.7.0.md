# Migrating from 0.7.0

Add `menus.list_active: "✔ %job%"` to your files in `languages/`. If you have not edited them, delete the folder instead and it will be created again.

For the `/job` subcommands, also add `messages.usage`, `messages.job_not_found`, `messages.already_joined`, `messages.not_joined`, `messages.list_title`, `messages.list_entry`, `messages.list_entry_active`, `messages.info`, `messages.info_limit` and `messages.info_blocked`. You can copy them from [`resources/languages`](../../resources/languages).
