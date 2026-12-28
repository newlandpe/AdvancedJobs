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

	/**
	 * @param list<JobAction> $actions
	 * @param list<string> $everyLevelCommands
	 * @param array<int, list<string>> $perLevelCommands
	 */
	private function __construct(
		public readonly string $id,
		public readonly ?string $name,
		public readonly ?string $information,
		public readonly string $icon,
		public readonly int $maxLevel,
		private Node $experience,
		private Node $multiplier,
		private Node $levelUpMoney,
		private array $everyLevelCommands,
		private array $perLevelCommands,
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
		[$everyLevelCommands, $perLevelCommands] = self::parseLevelUpCommands($data["level-up-commands"] ?? null);
		$job = new self(
			$id,
			isset($data["name"]) ? (string) $data["name"] : null,
			isset($data["information"]) ? (string) $data["information"] : null,
			(string) ($data["icon"] ?? ""),
			max(0, (int) ($data["max-level"] ?? 5)),
			Formula::parse($data["experience-per-level"] ?? 500),
			Formula::parse($data["multiplier"] ?? 0),
			Formula::parse($data["level-up-money"] ?? 0),
			$everyLevelCommands,
			$perLevelCommands,
			max(0.0, (float) ($data["limit"] ?? 0)),
			max(0, (int) ($data["cooldown"] ?? 30)) * 60,
			$actions
		);
		//fail on load rather than in the middle of the game
		for($level = 0; $level <= $job->maxLevel; $level++){
			$job->experienceFor($level);
			$job->multiplier($level);
			if($level > 0){
				$job->levelUpMoney($level);
			}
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

	/**
	 * Minimum and maximum per-action payout at the given level (with multiplier applied).
	 * Returns null when no action pays money.
	 *
	 * @return array{float, float}|null
	 */
	public function payoutRange(int $level) : ?array{
		$factor = 1 + $this->multiplier($level) / 100;
		$min = null;
		$max = null;
		foreach($this->actions as $action){
			if($action->money <= 0.0){
				continue;
			}
			$money = max(0.0, round($action->money * $factor, 2));
			$min = $min === null ? $money : min($min, $money);
			$max = $max === null ? $money : max($max, $money);
		}
		return $min !== null && $max !== null ? [$min, $max] : null;
	}

	/** One-time money bonus awarded when reaching the given level. */
	public function levelUpMoney(int $level) : float{
		return max(0.0, self::evaluate($this->levelUpMoney, $level));
	}

	/**
	 * Console commands executed when reaching the given level.
	 *
	 * @return list<string>
	 */
	public function levelUpCommands(int $level) : array{
		return array_merge($this->everyLevelCommands, $this->perLevelCommands[$level] ?? []);
	}

	/** @return array{list<string>, array<int, list<string>>} */
	private static function parseLevelUpCommands(mixed $raw) : array{
		if($raw === null || $raw === []){
			return [[], []];
		}
		if(is_string($raw)){
			$command = self::normalizeCommand($raw);
			return [$command !== "" ? [$command] : [], []];
		}
		if(!is_array($raw)){
			throw new \InvalidArgumentException("'level-up-commands' must be a list of commands or a level map");
		}
		if(array_is_list($raw)){
			return [self::parseCommandList($raw), []];
		}
		$every = [];
		$perLevel = [];
		foreach($raw as $key => $value){
			if(is_string($value)){
				$normalized = self::normalizeCommand($value);
				$commands = $normalized !== "" ? [$normalized] : [];
			}elseif(is_array($value)){
				$commands = self::parseCommandList($value);
			}else{
				throw new \InvalidArgumentException("Commands for level '$key' must be a string or list of strings");
			}
			if($key === "*" || $key === "all"){
				array_push($every, ...$commands);
			}elseif(is_int($key) && $key >= 1){
				$perLevel[$key] = array_merge($perLevel[$key] ?? [], $commands);
			}elseif(is_string($key) && ctype_digit($key) && (int) $key >= 1){
				$lvl = (int) $key;
				$perLevel[$lvl] = array_merge($perLevel[$lvl] ?? [], $commands);
			}else{
				throw new \InvalidArgumentException("Invalid level key '$key' in 'level-up-commands' (expected a positive integer or '*')");
			}
		}
		return [$every, $perLevel];
	}

	/**
	 * @param mixed[] $list
	 * @return list<string>
	 */
	private static function parseCommandList(array $list) : array{
		$commands = [];
		foreach($list as $entry){
			if(!is_string($entry)){
				throw new \InvalidArgumentException("Each level-up command must be a string");
			}
			$command = self::normalizeCommand($entry);
			if($command !== ""){
				$commands[] = $command;
			}
		}
		return $commands;
	}

	private static function normalizeCommand(string $command) : string{
		return ltrim(trim($command), "/");
	}

	private static function evaluate(Node $formula, int $level) : float{
		$value = $formula->evaluate($level);
		if(!is_finite($value)){
			throw new \InvalidArgumentException("A formula gives no finite number at level $level");
		}
		return $value;
	}
}
