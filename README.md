# AdvancedJobs

[![Build](https://github.com/newlandpe/AdvancedJobs/actions/workflows/build.yml/badge.svg)](https://github.com/newlandpe/AdvancedJobs/actions/workflows/build.yml)

This plugin lets players on PocketMine-MP servers take jobs and earn money through an economy plugin. Jobs are defined entirely in `jobs.yml`: what triggers them, which blocks, items or mobs count, and how levels, multipliers and earning limits work.

## Features

- **Configurable Jobs:** Define jobs in `jobs.yml` with triggers for breaking, placing, interacting, using, consuming, crafting, and killing.
- **Flexible Targets:** Select blocks, items, and mobs by name or wildcard, exclude some of them, and count only fully grown crops.
- **Levels and Multipliers:** Set the maximum level, the experience per level, and the money bonus as numbers, lists, or formulas.
- **Earning Limits:** Pause a job's payments for a cooldown after it reaches its limit.
- **Multiple Jobs:** Let players hold several jobs at once, with an optional maximum and configurable progress reset on quit.
- **Economy Support:** Pay salaries through EconomyAPI, BedrockEconomy, SimpleEconomy, or EconomyProviderAPI.
- **World Restrictions:** Disable progress in selected worlds and, by default, in creative mode.
- **Storage Formats:** Store player progress in YAML (`players.yml`), JSON (`players.json`), SQLite, or MySQL (via `libasynql`) using `storage.type` in `config.yml`, with migration between formats.
- **In-Game Forms:** Browse, join, and quit jobs with `/job`.
- **Localization:** Includes English and Ukrainian translations that follow the player's client language.

## Economy

Set `economy` in `config.yml`:

| Value | Plugin |
| --- | --- |
| `economyapi` | [EconomyAPI](https://github.com/ACM-PocketMine-MP/EconomyAPI) |
| `bedrockeconomy` | [BedrockEconomy](https://github.com/AxolotlBucketLabs/BedrockEconomy) |
| `simpleeconomy` | [SimpleEconomy](https://github.com/AxolotlBucketLabs/SimpleEconomy) |
| `economyproviderapi` | [EconomyProviderAPIPlugin](https://github.com/AxolotlBucketLabs/EconomyProviderAPI), backend set by `economyproviderapi-backend` |
| `auto` (default) | the first enabled one, in the order above |

To support another plugin, implement `EconomyProvider` and add it to `EconomyFactory`.

## Commands & Permissions

| Command | Permission | Default | Description |
| --- | --- | --- | --- |
| `/job` | `advancedjobs.command.job` | `true` | Open the Jobs Manager form. |
| `/job list` | `advancedjobs.command.job` | `true` | List the jobs and their IDs in chat. |
| `/job info <job>` | `advancedjobs.command.job` | `true` | Show the details of a job in chat. |
| `/job join <job>` | `advancedjobs.command.job` | `true` | Join a job. |
| `/job quit <job>` | `advancedjobs.command.job` | `true` | Quit a job immediately; `confirm-quit` applies only to the form. |
| `/job migrate <yaml\|json\|sqlite\|mysql>` | `advancedjobs.command.migrate` | `op` | Migrate player progress to another storage backend and update `config.yml`. |

`<job>` is the job ID or the name shown in your language, in any case. Alias: `/jobs`.

Set `interface-mode` in `config.yml` to `both` (default), `forms` (always opens the form, ignoring player subcommands), or `commands` (only text subcommands; `/job` shows usage). `/job migrate` works in all modes.

## Languages

The plugin ships with `en_US` and `uk_UA`. Messages follow the player's client language; `language` in `config.yml` sets the fallback. To add a language, create a file in `languages/` named after its locale.

## Jobs

Run `/job`, pick a job and join it. Several jobs can be active at once (see `max-jobs` in `config.yml`). By default, quitting keeps the level, experience, and limit state; each can be reset individually via `reset-on-quit` in `config.yml`.

```yaml
lumberjack:
  name: "Lumberjack"
  information: "Chop birch."
  max-level: 10
  experience-per-level: "500 + level * 250"
  multiplier: "min(level * 5, 30)"
  limit: 5000
  cooldown: 30
  actions:
    - trigger: block-break
      targets: ["birch_log"]
      money: 5
      experience: 5
```

The comments in [`jobs.yml`](resources/jobs.yml) describe every option.

Blocks that players place and break again count each time, so keep a `limit` on jobs that pay for breaking or placing.

## Events

Other plugins can listen to events in `LousWiteMC\AdvancedJobs\event`:

- `JobJoinEvent` *(cancellable)* — called before a player joins a job.
- `JobQuitEvent` *(cancellable)* — called before a player quits a job.
- `JobRewardEvent` *(cancellable)* — called before a reward is applied; money and experience can be modified.
- `JobLevelUpEvent` — called after a player levels up in a job.

## Migration

- [From 0.8.0](docs/migration/from-0.8.0.md)
- [From 0.7.0](docs/migration/from-0.7.0.md)
- [From 0.6.0](docs/migration/from-0.6.0.md)
- [From 0.5.0](docs/migration/from-0.5.0.md)

## Contributing

Contributions are welcome and appreciated! Here's how you can contribute:

1. Fork the project
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

Please make sure to update tests as appropriate and adhere to the existing coding style.

## License

This project is licensed under the GNU General Public License v3.0 (GPL-3.0). See the [LICENSE](LICENSE) file for details.
