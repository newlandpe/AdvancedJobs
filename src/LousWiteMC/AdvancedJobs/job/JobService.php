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

namespace LousWiteMC\AdvancedJobs\job;

use LousWiteMC\AdvancedJobs\economy\Payroll;
use LousWiteMC\AdvancedJobs\event\JobJoinEvent;
use LousWiteMC\AdvancedJobs\event\JobLevelUpEvent;
use LousWiteMC\AdvancedJobs\event\JobQuitEvent;
use LousWiteMC\AdvancedJobs\event\JobRewardEvent;
use LousWiteMC\AdvancedJobs\progress\JobProgress;
use LousWiteMC\AdvancedJobs\progress\ProgressStore;
use Newlandpe\Language\TranslatorInterface;
use pocketmine\console\ConsoleCommandSender;
use pocketmine\player\Player;
use pocketmine\utils\Config;

/** Joining, quitting and rewarding jobs. */
final class JobService{

	public function __construct(
		private JobRegistry $jobs,
		private ProgressStore $store,
		private Payroll $payroll,
		private TranslatorInterface $translator,
		private Config $settings
	){}

	public function setTranslator(TranslatorInterface $translator) : void{
		$this->translator = $translator;
	}

	/**
	 * Pays every active job of the player that has a matching action.
	 *
	 * @param list<string> $targets names of the block, item or entity involved
	 */
	public function handleTrigger(Player $player, string $trigger, array $targets, bool $ripe = true) : void{
		if($player->isCreative() && !$this->settings->get("allow-creative", false)){
			return;
		}
		if(in_array($player->getWorld()->getDisplayName(), (array) $this->settings->get("disabled-worlds", $this->settings->get("Debug-Worlds", [])), true)){
			return;
		}
		foreach($this->jobs->getAll() as $job){
			$progress = $this->store->get($player->getName(), $job->id);
			if(!$progress->active){
				continue;
			}
			foreach($job->actions as $action){
				if($action->trigger === $trigger && (!$action->ripe || $ripe) && $action->matches($targets)){
					$this->reward($player, $job, $progress, $action);
					break;
				}
			}
		}
	}

	private function reward(Player $player, Job $job, JobProgress $progress, JobAction $action) : void{
		$now = time();
		$wasBlocked = $progress->cooldownLeft($now) > 0;
		$initialMoney = $progress->previewMoney($job, $action->money, $now);
		$event = new JobRewardEvent($player, $job, $action, $initialMoney, $action->experience);
		$event->call();
		if($event->isCancelled()){
			return;
		}
		$money = $progress->applyMoney($job, $event->getMoney(), $now);
		$experience = $event->getExperience();
		$oldLevel = $progress->level;
		$leveledUp = $progress->addExperience($job, $experience);
		if($money > 0 || $experience > 0){
			$this->store->markDirty($player->getName(), $job->id);
		}

		$name = $this->jobs->getText($job, "name", $player);
		if($money > 0){
			$this->payroll->pay($player, $money, function(bool $success, float $paid) use ($player, $job, $progress, $money, $name) : void{
				if(!$success){
					$progress->refund($job, $money);
					$this->store->markDirty($player->getName(), $job->id);
				}elseif($paid > 0 && $player->isConnected()){
					$player->sendPopup($this->translator->translateFor($player, "messages.reward", ["job" => $name, "money" => $paid]));
				}
			});
		}
		if($leveledUp){
			(new JobLevelUpEvent($player, $job, $oldLevel, $progress->level))->call();
			$player->sendMessage($this->translator->translateFor($player, "messages.level_up", ["job" => $name, "level" => $progress->level]));
			$this->grantLevelUpRewards($player, $job, $name, $oldLevel, $progress->level);
		}
		if(!$wasBlocked && $progress->cooldownLeft($now) > 0){
			$player->sendMessage($this->translator->translateFor($player, "messages.limit_reached", ["job" => $name, "minutes" => intdiv($job->cooldown, 60)]));
		}
	}

	public function toggle(Player $player, Job $job) : void{
		if($this->store->get($player->getName(), $job->id)->active){
			$this->quit($player, $job);
		}else{
			$this->join($player, $job);
		}
	}

	public function join(Player $player, Job $job) : void{
		if($this->store->get($player->getName(), $job->id)->active){
			$this->notify($player, $job, "messages.already_joined");
			return;
		}
		$max = (int) $this->settings->get("max-jobs", 0);
		if($max > 0 && $this->store->countActive($player->getName(), array_keys($this->jobs->getAll())) >= $max){
			$player->sendMessage($this->translator->translateFor($player, "messages.too_many_jobs", ["max" => $max]));
			return;
		}
		$event = new JobJoinEvent($player, $job);
		$event->call();
		if($event->isCancelled()){
			return;
		}
		$progress = $this->store->getOrCreate($player->getName(), $job->id);
		$progress->active = true;
		$this->store->markDirty($player->getName(), $job->id);
		$this->notify($player, $job, "messages.joined");
	}

	public function quit(Player $player, Job $job) : void{
		$progress = $this->store->get($player->getName(), $job->id);
		if(!$progress->active){
			$this->notify($player, $job, "messages.not_joined");
			return;
		}
		$event = new JobQuitEvent($player, $job);
		$event->call();
		if($event->isCancelled()){
			return;
		}
		$progress->active = false;
		$reset = $this->settings->get("reset-on-quit", []);
		if(is_array($reset)){
			$progress->reset(
				(bool) ($reset["level"] ?? false),
				(bool) ($reset["experience"] ?? false),
				(bool) ($reset["limit"] ?? false)
			);
		}
		$this->store->markDirty($player->getName(), $job->id);
		$this->notify($player, $job, "messages.quit");
	}

	private function grantLevelUpRewards(Player $player, Job $job, string $jobName, int $oldLevel, int $newLevel) : void{
		$bonusMoney = 0.0;
		$console = null;
		for($level = $oldLevel + 1; $level <= $newLevel; $level++){
			$bonusMoney += $job->levelUpMoney($level);
			$commands = $job->levelUpCommands($level);
			if($commands !== []){
				$server = $player->getServer();
				$console ??= new ConsoleCommandSender($server, $server->getLanguage());
				foreach($commands as $template){
					$command = strtr($template, [
						"%player%" => $player->getName(),
						"%job%" => $jobName,
						"%id%" => $job->id,
						"%level%" => (string) $level,
					]);
					$server->dispatchCommand($console, $command);
				}
			}
		}
		if($bonusMoney > 0){
			$this->payroll->pay($player, $bonusMoney, function(bool $success, float $paid) use ($player, $jobName, $newLevel) : void{
				if($success && $paid > 0 && $player->isConnected()){
					$player->sendMessage($this->translator->translateFor($player, "messages.level_up_money", ["job" => $jobName, "money" => $paid, "level" => $newLevel]));
				}
			});
		}
	}

	private function notify(Player $player, Job $job, string $key) : void{
		$player->sendMessage($this->translator->translateFor($player, $key, ["job" => $this->jobs->getText($job, "name", $player)]));
	}
}
