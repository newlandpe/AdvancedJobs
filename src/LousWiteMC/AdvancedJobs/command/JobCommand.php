<?php

/*
 *
 *     _       _                               _     _       _
 *    / \   __| |_   ____ _ _ __   ___ ___  __| |   | | ___ | |__  ___
 *   / _ \ / _` \ \ / / _` | '_ \ / __/ _ \/ _` |_  | |/ _ \| '_ \/ __|
 *  / ___ \ (_| |\ V / (_| | | | | (_|  __/ (_| | |_| | (_) | |_) \__ \
 * /_/   \_\__,_| \_/ \__,_|_| |_|\___\___|\__,_|\___/ \___/|_.__/|___/
 *
 * This program is free software: you can redistribute and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, version 3 of the License.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * @author LousWiteMC
 * @author Serhii Cherneha
 * @link https://chernega.eu.org/
 *
 *
 */

declare(strict_types=1);

namespace LousWiteMC\AdvancedJobs\command;

use LousWiteMC\AdvancedJobs\form\JobForms;
use LousWiteMC\AdvancedJobs\job\Job;
use LousWiteMC\AdvancedJobs\job\JobRegistry;
use LousWiteMC\AdvancedJobs\job\JobService;
use LousWiteMC\AdvancedJobs\Main;
use LousWiteMC\AdvancedJobs\progress\ProgressMigrator;
use LousWiteMC\AdvancedJobs\progress\ProgressStore;
use LousWiteMC\AdvancedJobs\progress\ProgressStoreFactory;
use Newlandpe\Language\TranslatorInterface;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\plugin\PluginOwned;

final class JobCommand extends Command implements PluginOwned{

	public const MODE_BOTH = "both";
	public const MODE_FORMS = "forms";
	public const MODE_COMMANDS = "commands";

	/** @var list<string> */
	public const MODES = [self::MODE_BOTH, self::MODE_FORMS, self::MODE_COMMANDS];

	public function __construct(
		private Main $plugin,
		private JobForms $forms,
		private JobRegistry $jobs,
		private JobService $service,
		private ProgressStore $store,
		private TranslatorInterface $translator,
		private ProgressMigrator $migrator,
		private string $mode = self::MODE_BOTH
	){
		if(!in_array($this->mode, self::MODES, true)){
			throw new \RuntimeException("Unknown interface-mode '{$this->mode}', use " . implode(", ", self::MODES));
		}
		parent::__construct("job", "Browse, join and quit jobs", self::usageFor($this->mode), ["jobs"]);
		$this->setPermission("advancedjobs.command.job");
	}

	public function setTranslator(TranslatorInterface $translator) : void{
		$this->translator = $translator;
	}

	public function setMode(string $mode) : void{
		if(!in_array($mode, self::MODES, true)){
			throw new \RuntimeException("Unknown interface-mode '$mode', use " . implode(", ", self::MODES));
		}
		$this->mode = $mode;
		$this->setUsage(self::usageFor($mode));
	}

	private static function usageFor(string $mode) : string{
		return match($mode){
			self::MODE_FORMS => "/job",
			self::MODE_COMMANDS => "/job <list|info|join|quit> [job]",
			default => "/job [list|info|join|quit] [job]"
		};
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
		if(isset($args[0]) && strtolower($args[0]) === "migrate"){
			$this->handleMigrate($sender, array_slice($args, 1));
			return true;
		}
		if(isset($args[0]) && strtolower($args[0]) === "reload"){
			$this->handleReload($sender);
			return true;
		}
		if(!$sender instanceof Player){
			$sender->sendMessage($this->translator->translateFor($sender, "messages.command_only_for_players"));
			return true;
		}
		if($this->mode === self::MODE_FORMS){
			$this->forms->sendJobList($sender);
			return true;
		}
		if($args === []){
			if($this->mode === self::MODE_COMMANDS){
				$this->sendUsage($sender);
			}else{
				$this->forms->sendJobList($sender);
			}
			return true;
		}

		$action = strtolower(array_shift($args));
		if($action === "list" && $args === []){
			$this->sendJobNames($sender);
			return true;
		}
		//job names may contain spaces
		$query = implode(" ", $args);
		if(!in_array($action, ["info", "join", "quit"], true) || $query === ""){
			$this->sendUsage($sender);
			return true;
		}
		$job = $this->jobs->find($query, $sender);
		if($job === null){
			$sender->sendMessage($this->translator->translateFor($sender, "messages.job_not_found", ["job" => $query]));
			return true;
		}

		match($action){
			"info" => $this->sendJobDetails($sender, $job),
			"join" => $this->service->join($sender, $job),
			"quit" => $this->service->quit($sender, $job)
		};
		return true;
	}

	private function sendUsage(CommandSender $sender) : void{
		$key = $this->mode === self::MODE_COMMANDS ? "messages.usage_no_forms" : "messages.usage";
		$sender->sendMessage($this->translator->translateFor($sender, $key));
	}

	private function handleReload(CommandSender $sender) : void{
		if(!$sender->hasPermission("advancedjobs.command.reload")){
			$sender->sendMessage($this->translator->translateFor($sender, "messages.reload_no_permission"));
			return;
		}
		try{
			$result = $this->plugin->reload();
			$sender->sendMessage($this->translator->translateFor($sender, "messages.reload_done", [
				"jobs" => $result["jobs"],
				"locales" => $result["locales"]
			]));
		}catch(\Throwable $e){
			$sender->sendMessage($this->translator->translateFor($sender, "messages.reload_failed", ["error" => $e->getMessage()]));
		}
	}

	/** @param list<string> $args */
	private function handleMigrate(CommandSender $sender, array $args) : void{
		if(!$sender->hasPermission("advancedjobs.command.migrate")){
			$sender->sendMessage($this->translator->translateFor($sender, "messages.migrate_no_permission"));
			return;
		}
		if(count($args) !== 1){
			$sender->sendMessage($this->translator->translateFor($sender, "messages.migrate_usage", ["types" => implode("|", ProgressStoreFactory::TYPES)]));
			return;
		}
		$target = $args[0];
		if(!ProgressStoreFactory::isSupported($target)){
			$sender->sendMessage($this->translator->translateFor($sender, "messages.migrate_unknown", [
				"type" => $target,
				"types" => implode(", ", ProgressStoreFactory::TYPES)
			]));
			return;
		}
		$normalized = ProgressStoreFactory::normalizeType($target);
		if($normalized === $this->migrator->getCurrentType()){
			$sender->sendMessage($this->translator->translateFor($sender, "messages.migrate_same", ["type" => $normalized]));
			return;
		}
		try{
			$result = $this->migrator->migrate($normalized);
			$sender->sendMessage($this->translator->translateFor($sender, "messages.migrate_done", [
				"players" => $result["players"],
				"entries" => $result["entries"],
				"from" => $result["from"],
				"to" => $result["to"]
			]));
		}catch(\Throwable $e){
			$sender->sendMessage($this->translator->translateFor($sender, "messages.migrate_failed", ["error" => $e->getMessage()]));
		}
	}

	private function sendJobNames(Player $player) : void{
		$lines = [$this->translator->translateFor($player, "messages.list_title")];
		foreach($this->jobs->getAll() as $job){
			$key = $this->store->get($player->getName(), $job->id)->active ? "messages.list_entry_active" : "messages.list_entry";
			$lines[] = $this->translator->translateFor($player, $key, ["job" => $this->jobs->getText($job, "name", $player), "id" => $job->id]);
		}
		$player->sendMessage(implode("\n", $lines));
	}

	private function sendJobDetails(Player $player, Job $job) : void{
		$progress = $this->store->get($player->getName(), $job->id);
		$lines = [$this->translator->translateFor($player, "messages.info", [
			"job" => $this->jobs->getText($job, "name", $player),
			"info" => $this->jobs->getText($job, "information", $player),
			"level" => $progress->level,
			"max_level" => $job->maxLevel,
			"multiplier" => round($job->multiplier($progress->level), 2),
			"experience" => $progress->level >= $job->maxLevel ? "-" : $progress->experience . "/" . $job->experienceFor($progress->level)
		])];
		$payout = $job->payoutRange($progress->level);
		if($payout !== null){
			[$min, $max] = $payout;
			$lines[] = $min === $max
				? $this->translator->translateFor($player, "messages.info_payout", ["money" => $min])
				: $this->translator->translateFor($player, "messages.info_payout_range", ["min" => $min, "max" => $max]);
		}
		if($progress->level < $job->maxLevel){
			$nextLevel = $progress->level + 1;
			$levelUpMoney = round($job->levelUpMoney($nextLevel), 2);
			if($levelUpMoney > 0.0){
				$lines[] = $this->translator->translateFor($player, "messages.info_level_up_money", [
					"level" => $nextLevel,
					"money" => $levelUpMoney
				]);
			}
		}
		if($job->limit > 0){
			$lines[] = $this->translator->translateFor($player, "messages.info_limit", [
				"earned" => round($progress->earned, 2),
				"limit" => $job->limit,
				"minutes" => intdiv($job->cooldown, 60)
			]);
			$left = $progress->cooldownLeft(time());
			if($left > 0){
				$lines[] = $this->translator->translateFor($player, "messages.info_blocked", ["minutes" => (int) ceil($left / 60)]);
			}
		}
		$player->sendMessage(implode("\n", $lines));
	}

	public function getOwningPlugin() : Main{
		return $this->plugin;
	}
}
