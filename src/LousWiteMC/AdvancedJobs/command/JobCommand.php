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
use LousWiteMC\AdvancedJobs\progress\ProgressStore;
use Newlandpe\Language\PluginTranslator;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\plugin\PluginOwned;

final class JobCommand extends Command implements PluginOwned{

	public function __construct(
		private Main $plugin,
		private JobForms $forms,
		private JobRegistry $jobs,
		private JobService $service,
		private ProgressStore $store,
		private PluginTranslator $translator
	){
		parent::__construct("job", "Browse, join and quit jobs", "/job [list|info|join|quit] [job]");
		$this->setPermission("advancedjobs.command.job");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) : bool{
		if(!$sender instanceof Player){
			$sender->sendMessage($this->translator->translateFor($sender, "messages.command_only_for_players"));
			return true;
		}
		if($args === []){
			$this->forms->sendJobList($sender);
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
			$sender->sendMessage($this->translator->translateFor($sender, "messages.usage"));
			return true;
		}
		$job = $this->jobs->find($query, $sender);
		if($job === null){
			$sender->sendMessage($this->translator->translateFor($sender, "messages.job_not_found", ["job" => $query]));
			return true;
		}

		match($action){
			"info" => $this->forms->sendJobInfo($sender, $job),
			"join" => $this->join($sender, $job),
			"quit" => $this->quit($sender, $job)
		};
		return true;
	}

	private function sendJobNames(Player $player) : void{
		$lines = [$this->translator->translateFor($player, "menus.list_title")];
		foreach($this->jobs->getAll() as $job){
			$name = $this->jobs->getText($job, "name", $player);
			if($this->store->get($player->getName(), $job->id)->active){
				$name = $this->translator->translateFor($player, "menus.list_active", ["job" => $name]);
			}
			$lines[] = $this->translator->translateFor($player, "messages.list_entry", ["job" => $name, "id" => $job->id]);
		}
		$player->sendMessage(implode("\n", $lines));
	}

	private function join(Player $player, Job $job) : void{
		if($this->store->get($player->getName(), $job->id)->active){
			$player->sendMessage($this->translator->translateFor($player, "messages.already_joined", ["job" => $this->jobs->getText($job, "name", $player)]));
			return;
		}
		$this->service->toggle($player, $job);
	}

	private function quit(Player $player, Job $job) : void{
		if(!$this->store->get($player->getName(), $job->id)->active){
			$player->sendMessage($this->translator->translateFor($player, "messages.not_joined", ["job" => $this->jobs->getText($job, "name", $player)]));
			return;
		}
		$this->forms->quit($player, $job);
	}

	public function getOwningPlugin() : Main{
		return $this->plugin;
	}
}
