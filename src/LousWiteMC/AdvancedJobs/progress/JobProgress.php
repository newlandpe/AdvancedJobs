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

namespace LousWiteMC\AdvancedJobs\progress;

use LousWiteMC\AdvancedJobs\job\Job;

/** A player's state in one job. */
final class JobProgress{

	public function __construct(
		public bool $active = false,
		public int $level = 0,
		public int $experience = 0,
		public float $earned = 0,
		public int $blockedUntil = 0
	){}

	/**
	 * Lifts an expired cooldown and returns the seconds still left.
	 *
	 * @phpstan-impure
	 */
	public function cooldownLeft(int $now) : int{
		if($this->blockedUntil !== 0 && $now >= $this->blockedUntil){
			$this->blockedUntil = 0;
			$this->earned = 0;
		}
		return max(0, $this->blockedUntil - $now);
	}

	/** Computes the money reward for a base payout without mutating progress. */
	public function previewMoney(Job $job, float $base, int $now) : float{
		if($this->cooldownLeft($now) > 0){
			return 0.0;
		}
		$money = round($base * (1 + $job->multiplier($this->level) / 100), 2);
		if($job->limit > 0){
			$money = min($money, max(0.0, $job->limit - $this->earned));
		}
		return max(0.0, $money);
	}

	/** Records an already-computed money reward against the job limit and returns the amount to pay. */
	public function applyMoney(Job $job, float $amount, int $now) : float{
		if($amount <= 0.0 || $this->cooldownLeft($now) > 0){
			return 0.0;
		}
		$money = round($amount, 2);
		if($job->limit > 0){
			$money = min($money, max(0.0, $job->limit - $this->earned));
			$this->earned += $money;
			if($this->earned >= $job->limit){
				$this->blockedUntil = $now + $job->cooldown;
			}
		}
		return $money;
	}

	/** Applies the multiplier and the earning limit; returns the money to pay. */
	public function earn(Job $job, float $base, int $now) : float{
		return $this->applyMoney($job, $this->previewMoney($job, $base, $now), $now);
	}

	/** Takes back money that the economy refused to pay. */
	public function refund(Job $job, float $money) : void{
		$this->earned = max(0.0, $this->earned - $money);
		if($this->earned < $job->limit){
			$this->blockedUntil = 0;
		}
	}

	/** Whether this progress holds only default values and does not need to be stored. */
	public function isDefault() : bool{
		return !$this->active
			&& $this->level === 0
			&& $this->experience === 0
			&& $this->earned <= 0.0
			&& $this->blockedUntil === 0;
	}

	/** Resets the selected fields when a player quits the job. */
	public function reset(bool $level, bool $experience, bool $limit) : void{
		if($level){
			$this->level = 0;
		}
		if($experience){
			$this->experience = 0;
		}
		if($limit){
			$this->earned = 0.0;
			$this->blockedUntil = 0;
		}
	}

	/** Returns true if at least one level was gained. */
	public function addExperience(Job $job, int $amount) : bool{
		if($amount <= 0 || $this->level >= $job->maxLevel){
			return false;
		}
		$before = $this->level;
		$this->experience += $amount;
		while($this->level < $job->maxLevel && $this->experience >= ($need = $job->experienceFor($this->level))){
			$this->experience -= $need;
			$this->level++;
		}
		if($this->level >= $job->maxLevel){
			$this->experience = 0;
		}
		return $this->level > $before;
	}
}
