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

use LousWiteMC\AdvancedJobs\job\formula\Formula;
use LousWiteMC\AdvancedJobs\job\formula\Node;

/** A job as described in jobs.yml. */
final class Job{

	/** @param list<JobAction> $actions */
	private function __construct(
		public readonly string $id,
		public readonly ?string $name,
		public readonly ?string $information,
		public readonly string $icon,
		public readonly int $maxLevel,
		private Node $experience,
		private Node $multiplier,
		public readonly float $limit,
		public readonly int $cooldown,
		public readonly array $actions
	){}

	/** @param mixed[] $data */
	public static function fromArray(string $id, array $data) : self{
		if(!is_array($data["actions"] ?? null) || $data["actions"] === []){
			throw new \InvalidArgumentException("A job needs a non-empty 'actions' list");
		}
		$actions = [];
		foreach($data["actions"] as $action){
			if(!is_array($action)){
				throw new \InvalidArgumentException("Each action must be a section");
			}
			$actions[] = JobAction::fromArray($action);
		}
		$job = new self(
			$id,
			isset($data["name"]) ? (string) $data["name"] : null,
			isset($data["information"]) ? (string) $data["information"] : null,
			(string) ($data["icon"] ?? ""),
			max(0, (int) ($data["max-level"] ?? 5)),
			Formula::parse($data["experience-per-level"] ?? 500),
			Formula::parse($data["multiplier"] ?? 0),
			max(0.0, (float) ($data["limit"] ?? 0)),
			max(0, (int) ($data["cooldown"] ?? 30)) * 60,
			$actions
		);
		//fail on load rather than in the middle of the game
		for($level = 0; $level <= $job->maxLevel; $level++){
			$job->experienceFor($level);
			$job->multiplier($level);
		}
		return $job;
	}

	/** Experience needed to advance from the given level. */
	public function experienceFor(int $level) : int{
		return max(1, (int) round(self::evaluate($this->experience, $level)));
	}

	/** Money bonus at the given level, in percent. */
	public function multiplier(int $level) : float{
		return max(-100.0, self::evaluate($this->multiplier, $level));
	}

	private static function evaluate(Node $formula, int $level) : float{
		$value = $formula->evaluate($level);
		if(!is_finite($value)){
			throw new \InvalidArgumentException("A formula gives no finite number at level $level");
		}
		return $value;
	}
}
