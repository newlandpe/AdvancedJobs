<?php

declare(strict_types=1);

namespace LousWiteMC\AdvancedJobs;

/** One rule of a job: which trigger and targets pay how much. */
final class JobAction{

	/**
	 * @param list<string> $targets
	 * @param list<string> $exclude
	 */
	public function __construct(
		public readonly string $trigger,
		private array $targets,
		private array $exclude,
		public readonly bool $ripe,
		public readonly float $money,
		public readonly int $experience
	){}

	/** @param mixed[] $data */
	public static function fromArray(array $data) : self{
		$trigger = $data["trigger"] ?? null;
		if(!is_string($trigger) || $trigger === ""){
			throw new \InvalidArgumentException("An action needs a 'trigger'");
		}
		$list = static fn(mixed $v) : array => array_values(array_map(
			static fn(mixed $s) : string => strtolower((string) $s),
			(array) $v
		));
		return new self(
			ltrim($trigger, "\\"),
			$list($data["targets"] ?? "*"),
			$list($data["exclude"] ?? []),
			(bool) ($data["ripe"] ?? false),
			max(0.0, (float) ($data["money"] ?? 0)),
			max(0, (int) ($data["experience"] ?? 0))
		);
	}

	/** @param list<string> $names */
	public function matches(array $names) : bool{
		if($this->any($this->exclude, $names)){
			return false;
		}
		//"*" also covers events that have no target at all
		return in_array("*", $this->targets, true) || $this->any($this->targets, $names);
	}

	/**
	 * @param list<string> $patterns
	 * @param list<string> $names
	 */
	private function any(array $patterns, array $names) : bool{
		foreach($patterns as $pattern){
			foreach($names as $name){
				if(fnmatch($pattern, $name)){
					return true;
				}
			}
		}
		return false;
	}
}
