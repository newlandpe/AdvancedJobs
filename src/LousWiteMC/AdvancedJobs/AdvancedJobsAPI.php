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

namespace LousWiteMC\AdvancedJobs;

use LousWiteMC\AdvancedJobs\job\Job;
use LousWiteMC\AdvancedJobs\job\JobRegistry;
use LousWiteMC\AdvancedJobs\job\JobService;
use LousWiteMC\AdvancedJobs\listener\ExternalTriggers;
use LousWiteMC\AdvancedJobs\progress\JobProgress;
use LousWiteMC\AdvancedJobs\progress\ProgressStore;
use pocketmine\player\Player;

/** Public facade for third-party plugins integrating with AdvancedJobs. */
final class AdvancedJobsAPI{

	public function __construct(
		private readonly JobRegistry $jobs,
		private readonly JobService $service,
		private readonly ProgressStore $store
	){}

	/** @return array<string, Job> */
	public function getJobs() : array{
		return $this->jobs->getAll();
	}

	public function getJob(string $id) : ?Job{
		return $this->jobs->get($id);
	}

	/** @return list<Job> */
	public function getActiveJobs(Player|string $player) : array{
		$name = $player instanceof Player ? $player->getName() : $player;
		$active = [];
		foreach($this->jobs->getAll() as $job){
			if($this->store->get($name, $job->id)->active){
				$active[] = $job;
			}
		}
		return $active;
	}

	public function hasJob(Player|string $player, string $jobId) : bool{
		$name = $player instanceof Player ? $player->getName() : $player;
		return $this->store->get($name, $jobId)->active;
	}

	/** Returns a detached copy so callers cannot mutate cached progress directly. */
	public function getProgress(Player|string $player, string $jobId) : JobProgress{
		$name = $player instanceof Player ? $player->getName() : $player;
		return clone $this->store->get($name, $jobId);
	}

	public function getJobName(Job $job, Player $player) : string{
		return $this->jobs->getText($job, "name", $player);
	}

	public function joinJob(Player $player, Job $job) : void{
		$this->service->join($player, $job);
	}

	public function quitJob(Player $player, Job $job) : void{
		$this->service->quit($player, $job);
	}

	/**
	 * Fires a trigger declared with ExternalTriggers::register() so the player's matching job actions pay.
	 *
	 * @param list<string> $targets names involved (item, block or entity), matched against the action's targets
	 */
	public function trigger(Player $player, string $trigger, array $targets = []) : void{
		$trigger = strtolower($trigger);
		if(!ExternalTriggers::has($trigger)){
			throw new \InvalidArgumentException("Trigger '$trigger' is not registered with ExternalTriggers::register()");
		}
		$this->service->handleTrigger($player, $trigger, array_map(strtolower(...), $targets));
	}
}
