# <img src=".github/logo.png" align="right" width="128" alt="AdvancedJobs logo">AdvancedJobs [![Build](https://github.com/newlandpe/AdvancedJobs/actions/workflows/build.yml/badge.svg)](https://github.com/newlandpe/AdvancedJobs/actions/workflows/build.yml)

This plugin lets players on PocketMine-MP servers take jobs and earn money through an economy plugin. Jobs are defined entirely in `jobs.yml`: what triggers them, which blocks, items or mobs count, and how levels, multipliers and earning limits work.

## Features

- **Configurable Jobs:** Define jobs in `jobs.yml` with triggers for breaking, placing, interacting, using, consuming, crafting, and killing.
- **Flexible Targets:** Select blocks, items, and mobs by name or wildcard, exclude some of them, and count only fully grown crops.
- **Levels and Multipliers:** Set the maximum level, the experience per level, and the money bonus as numbers, lists, or formulas.
- **Level-Up Rewards:** Grant one-time `level-up-money` bonuses (ignoring earning limits and cooldowns) and run `level-up-commands` from the console on every level or specific levels.
- **Earning Limits:** Pause a job's payments for a cooldown after it reaches its limit.
- **Multiple Jobs:** Let players hold several jobs at once, with an optional maximum and configurable progress reset on quit.
- **Economy Support:** Pay salaries through EconomyAPI, BedrockEconomy, SimpleEconomy, or EconomyProviderAPI.
- **World Restrictions:** Disable progress in selected worlds and, by default, in creative mode.
- **Storage Formats:** Store player progress in YAML (`players.yml`), JSON (`players.json`), SQLite, or MySQL (via `libasynql`) using `storage.type` in `config.yml`, with migration between formats.
- **In-Game Forms:** Browse, join, and quit jobs with `/job`.
- **Localization:** Includes English and Ukrainian translations that follow the player's client language.
- **ScoreHud Integration:** Show active jobs, levels, experience, and bonus percentages on scoreboards.

## Economy

Set `economy` in `config.yml`:

| Value | Plugin |
| --- | --- |
| `economyapi` | [EconomyAPI](https://github.com/ACM-PocketMine-MP/EconomyAPI) |
| `bedrockeconomy` | [BedrockEconomy](https://github.com/AxolotlBucketLabs/BedrockEconomy) |
| `simpleeconomy` | [SimpleEconomy](https://github.com/AxolotlBucketLabs/SimpleEconomy) |
| `economyproviderapi` | [EconomyProviderAPIPlugin](https://github.com/AxolotlBucketLabs/EconomyProviderAPI), backend set by `economyproviderapi-backend` |
| `auto` (default) | the first enabled one, in the order above |

Other plugins can add their own economy without forking AdvancedJobs: implement `EconomyProvider` and register a factory that returns `null` while the economy is unavailable.

```php
use LousWiteMC\AdvancedJobs\economy\EconomyFactory;

// In onLoad() or onEnable(); add AdvancedJobs to "load-before" in your plugin.yml
// so this runs before AdvancedJobs picks its economy.
EconomyFactory::register("myeconomy", fn() => $this->isEnabled() ? new MyEconomyProvider() : null);
```

Then set `economy: myeconomy` in `config.yml`. With `economy: auto`, registered economies are tried after the built-in ones. Use `EconomyFactory::unregister()` to remove one.

## Commands & Permissions

| Command | Permission | Default | Description |
| --- | --- | --- | --- |
| `/job` | `advancedjobs.command.job` | `true` | Open the Jobs Manager form. |
| `/job list` | `advancedjobs.command.job` | `true` | List the jobs and their IDs in chat. |
| `/job info <job>` | `advancedjobs.command.job` | `true` | Show the details of a job in chat. |
| `/job join <job>` | `advancedjobs.command.job` | `true` | Join a job. |
| `/job quit <job>` | `advancedjobs.command.job` | `true` | Quit a job immediately; `confirm-quit` applies only to the form. |
| `/job migrate <yaml\|json\|sqlite\|mysql>` | `advancedjobs.command.migrate` | `op` | Migrate player progress to another storage backend and update `config.yml`. |
| `/job reload` | `advancedjobs.command.reload` | `op` | Reload `config.yml`, `jobs.yml`, and language files without restarting. |

`<job>` is the job ID or the name shown in your language, in any case. Alias: `/jobs`.

Set `interface-mode` in `config.yml` to `both` (default), `forms` (always opens the form, ignoring player subcommands), or `commands` (only text subcommands; `/job` shows usage). `/job migrate` and `/job reload` work in all modes.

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
  level-up-money: "level * 250"
  level-up-commands:
    "*":
      - "give \"%player%\" diamond 1"
    5:
      - "say %player% reached level %level% as %job%!"
  limit: 5000
  cooldown: 30
  actions:
    - trigger: block-break
      targets: ["birch_log"]
      money: 5
      experience: 5
```

The comments in [`jobs.yml`](resources/jobs.yml) describe every option.

## Form Button Icons

`jobs.yml`'s `icon` value controls each job's list button. The `button-icons` section in `config.yml` controls the join, quit, back, and active-job buttons. Each value uses the same format: a resource-pack texture path, an HTTP(S) image URL, or `""` to omit the icon. The defaults use the shared [`NewLand Plugin Icons`](https://github.com/newlandpe/newland-rp/tree/plugin-icons) resource pack, which must be in the server's resource stack for clients to see those icons.

Blocks that players place and break again count each time, so keep a `limit` on jobs that pay for breaking or placing.

## Developer API

### `AdvancedJobsAPI` Facade

Access the public developer API through `Main::getInstance()?->getApi()`:

```php
use LousWiteMC\AdvancedJobs\Main as AdvancedJobsMain;

$api = AdvancedJobsMain::getInstance()?->getApi();
if ($api !== null) {
    $activeJobs = $api->getActiveJobs($player);
    $hasMiner = $api->hasJob($player, "miner");
    $progress = $api->getProgress($player, "miner"); // detached copy
}
```

Available methods on `AdvancedJobsAPI`:

- `$api->getJobs(): array<string, Job>` — return all loaded jobs keyed by ID.
- `$api->getJob(string $id): ?Job` — look up a job by its ID.
- `$api->getActiveJobs(Player|string $player): list<Job>` — return the player's active jobs.
- `$api->hasJob(Player|string $player, string $jobId): bool` — check whether a player currently holds a job.
- `$api->getProgress(Player|string $player, string $jobId): JobProgress` — return a cloned copy of the player's progress for a job.
- `$api->getJobName(Job $job, Player $player): string` — return the localized job name for a player.
- `$api->joinJob(Player $player, Job $job): void` — join a job (fires `JobJoinEvent` and checks `max-jobs`).
- `$api->quitJob(Player $player, Job $job): void` — quit a job (fires `JobQuitEvent` and applies `reset-on-quit`).
- `$api->trigger(Player $player, string $trigger, array $targets = []): void` — fire an external trigger (see below).

### External Triggers

The server core has no events for fishing, breeding, enchanting, or smelting with a known player, so jobs cannot listen to them directly. Another plugin can declare its own trigger and fire it from its own events:

```php
use LousWiteMC\AdvancedJobs\listener\ExternalTriggers;
use LousWiteMC\AdvancedJobs\Main as AdvancedJobsMain;

// In onLoad() or onEnable(); add AdvancedJobs to "load-before" in your plugin.yml
// so this runs before jobs.yml is loaded, otherwise jobs using it are skipped.
ExternalTriggers::register("fish");

// Later, from your own event handler:
AdvancedJobsMain::getInstance()?->getApi()?->trigger($player, "fish", ["salmon"]);
```

Then use it in `jobs.yml` like any built-in trigger:

```yaml
fisher:
  actions:
    - trigger: fish
      targets: ["salmon", "cod"]
      money: 10
      experience: 5
```

Names in `trigger()` are matched against `targets` and `exclude` (wildcards work). `trigger()` throws `InvalidArgumentException` for a trigger that was not registered. Built-in trigger names cannot be registered. `ExternalTriggers::unregister()` removes a trigger.

## Events

AdvancedJobs dispatches custom PocketMine-MP events under the `LousWiteMC\AdvancedJobs\event` namespace so other plugins can react to job lifecycle changes, modify rewards, or restrict joining and quitting jobs.

### JobJoinEvent

Dispatched after `already_joined` and `max-jobs` checks pass, immediately before the player joins the job. This event is **cancellable** — calling `$event->cancel()` prevents the player from joining.

**Methods:**
- `$event->getPlayer(): Player`
- `$event->getJob(): LousWiteMC\AdvancedJobs\job\Job`

```php
use LousWiteMC\AdvancedJobs\event\JobJoinEvent;
use pocketmine\event\Listener;

class MyJobJoinListener implements Listener {

    /**
     * @param JobJoinEvent $event
     * @priority NORMAL
     */
    public function onJobJoin(JobJoinEvent $event): void {
        $player = $event->getPlayer();
        $job = $event->getJob();

        if ($job->id === "killer" && !$player->hasPermission("myplugin.job.killer")) {
            $event->cancel();
            $player->sendMessage("§cYou are not allowed to join the killer job.");
        }
    }
}
```

### JobQuitEvent

Dispatched immediately before an active player quits a job (and before any `reset-on-quit` resets are applied). This event is **cancellable** — calling `$event->cancel()` prevents the player from quitting.

**Methods:**
- `$event->getPlayer(): Player`
- `$event->getJob(): LousWiteMC\AdvancedJobs\job\Job`

```php
use LousWiteMC\AdvancedJobs\event\JobQuitEvent;
use pocketmine\event\Listener;

class MyJobQuitListener implements Listener {

    /**
     * @param JobQuitEvent $event
     * @priority NORMAL
     */
    public function onJobQuit(JobQuitEvent $event): void {
        $player = $event->getPlayer();
        $job = $event->getJob();
        $player->getServer()->getLogger()->info("{$player->getName()} quit job {$job->id}.");
    }
}
```

### JobRewardEvent

Dispatched when a player triggers a matching job action, immediately before money and experience are applied (and before earning limits are updated). This event is **cancellable** — calling `$event->cancel()` skips both the payout and experience gain.

**Methods:**
- `$event->getPlayer(): Player`
- `$event->getJob(): LousWiteMC\AdvancedJobs\job\Job`
- `$event->getAction(): LousWiteMC\AdvancedJobs\job\JobAction`
- `$event->getMoney(): float`
- `$event->setMoney(float $money): void` (clamped to `>= 0.0`)
- `$event->getExperience(): int`
- `$event->setExperience(int $experience): void` (clamped to `>= 0`)

```php
use LousWiteMC\AdvancedJobs\event\JobRewardEvent;
use pocketmine\event\Listener;

class MyJobRewardListener implements Listener {

    /**
     * @param JobRewardEvent $event
     * @priority NORMAL
     */
    public function onJobReward(JobRewardEvent $event): void {
        $player = $event->getPlayer();

        if ($player->hasPermission("myplugin.jobs.vip")) {
            $event->setMoney($event->getMoney() * 1.5);
            $event->setExperience($event->getExperience() * 2);
        }
    }
}
```

### JobLevelUpEvent

Dispatched after a player gains one or more levels in a job (right before the level-up chat message is sent). This event is **not cancellable**.

**Methods:**
- `$event->getPlayer(): Player`
- `$event->getJob(): LousWiteMC\AdvancedJobs\job\Job`
- `$event->getOldLevel(): int`
- `$event->getNewLevel(): int`

```php
use LousWiteMC\AdvancedJobs\event\JobLevelUpEvent;
use pocketmine\event\Listener;

class MyJobLevelUpListener implements Listener {

    /**
     * @param JobLevelUpEvent $event
     * @priority NORMAL
     */
    public function onJobLevelUp(JobLevelUpEvent $event): void {
        $player = $event->getPlayer();
        $job = $event->getJob();
        $oldLevel = $event->getOldLevel();
        $newLevel = $event->getNewLevel();

        $player->getServer()->broadcastMessage(
            "§a{$player->getName()} leveled up in {$job->id} ({$oldLevel} -> {$newLevel})!"
        );
    }
}
```

### Registering Event Listeners

Register your listener classes in your plugin's `onEnable()` method:

```php
$pluginManager = $this->getServer()->getPluginManager();
$pluginManager->registerEvents(new MyJobJoinListener(), $this);
$pluginManager->registerEvents(new MyJobQuitListener(), $this);
$pluginManager->registerEvents(new MyJobRewardListener(), $this);
$pluginManager->registerEvents(new MyJobLevelUpListener(), $this);
```

## Supported ScoreHud Tags

AdvancedJobs provides tags for integration with [ScoreHud](https://github.com/AxolotlBucketLabs/ScoreHud), displaying a player's active jobs and progress on scoreboards. When a player has no active job, `{advancedjobs.job}` uses `scorehud.none` from the language files (`None` / `Немає` by default). For players with multiple active jobs, the progress tags reflect the first active job.

| Tag | Description |
| --- | --- |
| `{advancedjobs.job}` | Localized name(s) of the player's active job(s), or `scorehud.none`. |
| `{advancedjobs.job_count}` | Number of active jobs the player currently holds. |
| `{advancedjobs.level}` | Level of the primary active job (`0` if none). |
| `{advancedjobs.max_level}` | Maximum level of the primary active job (`0` if none). |
| `{advancedjobs.experience}` | Experience progress (`earned/needed`, `-` at max level, `0` if none). |
| `{advancedjobs.multiplier}` | Bonus percentage of the primary active job (`0` if none). |

**Example Usage in ScoreHud Configuration:**

```yaml
# Example ScoreHud configuration snippet
scoreboard:
  title: "§l§bMy Server"
  lines:
    - "§f"
    - "§eJob: §a{advancedjobs.job}"
    - "§eLevel: §a{advancedjobs.level}/{advancedjobs.max_level}"
    - "§eXP: §b{advancedjobs.experience}"
    - "§eBonus: §a+{advancedjobs.multiplier}%"
    - "§f"
```

## Migration

- [From 0.12.0](docs/migration/from-0.12.0.md)
- [From 0.11.0](docs/migration/from-0.11.0.md)
- [From 0.10.0](docs/migration/from-0.10.0.md)
- [From 0.9.0](docs/migration/from-0.9.0.md)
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
