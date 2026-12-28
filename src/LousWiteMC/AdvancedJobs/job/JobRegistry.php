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

use LousWiteMC\AdvancedJobs\i18n\PrefixedTranslator;
use pocketmine\player\Player;

/** Holds the jobs described in jobs.yml. */
final class JobRegistry{

	/** @var array<string, Job> */
	private array $jobs = [];

	public function __construct(private PrefixedTranslator $translator){}

	public function setTranslator(PrefixedTranslator $translator) : void{
		$this->translator = $translator;
	}

	/**
	 * @param mixed[] $config
	 * @param \Closure(string) : void $registerTrigger throws InvalidArgumentException for an unknown trigger
	 */
	public function load(array $config, \Closure $registerTrigger, \Logger $logger) : void{
		$this->jobs = [];
		foreach($config as $id => $data){
			try{
				if(!is_array($data)){
					throw new \InvalidArgumentException("A job must be a section");
				}
				$job = Job::fromArray((string) $id, $data);
				foreach($job->actions as $action){
					$registerTrigger($action->trigger);
				}
				$this->jobs[$job->id] = $job;
			}catch(\InvalidArgumentException $e){
				$logger->error("jobs.yml: job '$id' skipped: " . $e->getMessage());
			}
		}
		if($this->jobs === []){
			$logger->warning("No jobs loaded. If jobs.yml is from an older version, delete it to get the new format.");
		}
	}

	/** @return array<string, Job> */
	public function getAll() : array{
		return $this->jobs;
	}

	public function get(string $id) : ?Job{
		return $this->jobs[$id] ?? null;
	}

	/** Finds a job by its ID or by the name the player sees, ignoring case. */
	public function find(string $query, Player $player) : ?Job{
		$query = mb_strtolower($query);
		foreach($this->jobs as $job){
			if(mb_strtolower($job->id) === $query){
				return $job;
			}
		}
		foreach($this->jobs as $job){
			if(mb_strtolower($this->getText($job, "name", $player)) === $query){
				return $job;
			}
		}
		return null;
	}

	public function getText(Job $job, string $field, Player $player) : string{
		$fixed = $field === "name" ? $job->name : $job->information;
		if($fixed !== null){
			return $fixed;
		}
		$key = "jobs." . $job->id . "." . $field;
		foreach([$player->getLocale(), $this->translator->getDefaultLocale()] as $locale){
			if($this->translator->hasTranslation($locale, $key)){
				return $this->translator->translate($locale, $key);
			}
		}
		return $field === "name" ? $job->id : "";
	}
}
