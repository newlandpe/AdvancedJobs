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

namespace LousWiteMC\AdvancedJobs\listener;

use Ifera\ScoreHud\event\PlayerTagsUpdateEvent;
use Ifera\ScoreHud\event\TagsResolveEvent;
use Ifera\ScoreHud\scoreboard\ScoreTag;
use LousWiteMC\AdvancedJobs\event\JobJoinEvent;
use LousWiteMC\AdvancedJobs\event\JobLevelUpEvent;
use LousWiteMC\AdvancedJobs\event\JobQuitEvent;
use LousWiteMC\AdvancedJobs\event\JobRewardEvent;
use LousWiteMC\AdvancedJobs\job\Job;
use LousWiteMC\AdvancedJobs\job\JobRegistry;
use LousWiteMC\AdvancedJobs\progress\ProgressStore;
use Newlandpe\Language\TranslatorInterface;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\scheduler\ClosureTask;

/** Provides ScoreHud tags for players' active jobs and progress. */
final class ScoreHudListener implements Listener{

	/** @var array<string, true> */
	private array $pending = [];

	public function __construct(
		private PluginBase $plugin,
		private JobRegistry $jobs,
		private ProgressStore $store,
		private TranslatorInterface $translator
	){}

	public function reload(TranslatorInterface $translator) : void{
		$this->translator = $translator;
		foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
			$this->scheduleUpdate($player);
		}
	}

	/** @priority MONITOR */
	public function onJobJoin(JobJoinEvent $event) : void{
		$this->scheduleUpdate($event->getPlayer());
	}

	/** @priority MONITOR */
	public function onJobQuit(JobQuitEvent $event) : void{
		$this->scheduleUpdate($event->getPlayer());
	}

	/** @priority MONITOR */
	public function onJobReward(JobRewardEvent $event) : void{
		$this->scheduleUpdate($event->getPlayer());
	}

	/** @priority MONITOR */
	public function onJobLevelUp(JobLevelUpEvent $event) : void{
		$this->scheduleUpdate($event->getPlayer());
	}

	/** @priority MONITOR */
	public function onPlayerJoin(PlayerJoinEvent $event) : void{
		$this->scheduleUpdate($event->getPlayer());
	}

	public function onTagResolve(TagsResolveEvent $event) : void{
		$tag = $event->getTag();
		$values = $this->resolveValues($event->getPlayer());
		if(isset($values[$tag->getName()])){
			$tag->setValue($values[$tag->getName()]);
		}
	}

	private function scheduleUpdate(Player $player) : void{
		$key = strtolower($player->getName());
		if(isset($this->pending[$key])){
			return;
		}
		$this->pending[$key] = true;
		$this->plugin->getScheduler()->scheduleDelayedTask(new ClosureTask(function() use ($player, $key) : void{
			unset($this->pending[$key]);
			if($player->isOnline()){
				$this->updatePlayerTags($player);
			}
		}), 1);
	}

	private function updatePlayerTags(Player $player) : void{
		$tags = [];
		foreach($this->resolveValues($player) as $name => $value){
			$tags[] = new ScoreTag($name, $value);
		}
		(new PlayerTagsUpdateEvent($player, $tags))->call();
	}

	/** @return array<string, string> */
	private function resolveValues(Player $player) : array{
		$active = [];
		foreach($this->jobs->getAll() as $job){
			if($this->store->get($player->getName(), $job->id)->active){
				$active[] = $job;
			}
		}
		$names = array_map(fn(Job $j) : string => $this->jobs->getText($j, "name", $player), $active);
		$jobText = $names === [] ? $this->translator->translateFor($player, "scorehud.none") : implode(", ", $names);
		$primary = $active[0] ?? null;
		if($primary === null){
			return [
				"advancedjobs.job" => $jobText,
				"advancedjobs.job_count" => "0",
				"advancedjobs.level" => "0",
				"advancedjobs.max_level" => "0",
				"advancedjobs.experience" => "0",
				"advancedjobs.multiplier" => "0"
			];
		}
		$progress = $this->store->get($player->getName(), $primary->id);
		return [
			"advancedjobs.job" => $jobText,
			"advancedjobs.job_count" => (string) count($active),
			"advancedjobs.level" => (string) $progress->level,
			"advancedjobs.max_level" => (string) $primary->maxLevel,
			"advancedjobs.experience" => $progress->level >= $primary->maxLevel ? "-" : $progress->experience . "/" . $primary->experienceFor($progress->level),
			"advancedjobs.multiplier" => (string) round($primary->multiplier($progress->level), 2)
		];
	}
}
