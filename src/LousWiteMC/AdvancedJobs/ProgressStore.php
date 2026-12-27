<?php

declare(strict_types=1);

namespace LousWiteMC\AdvancedJobs;

use pocketmine\utils\Config;

/** Persists player progress in PlayerData.yml. */
final class ProgressStore{

	/** Job numbers used by versions before 0.6.0 */
	private const LEGACY_IDS = [1 => "woodcutter", 2 => "killer", 3 => "miner", 4 => "builder"];

	/** @var array<string, array<string, JobProgress>> */
	private array $players = [];
	private bool $dirty = false;

	public function __construct(private Config $config){
		foreach($config->getAll() as $name => $jobs){
			if(!is_array($jobs)){
				continue;
			}
			if(isset($jobs["JobID"])){
				$id = self::LEGACY_IDS[(int) $jobs["JobID"]] ?? null;
				$jobs = $id === null ? [] : [$id => ["active" => true]];
				$this->dirty = true;
			}
			foreach($jobs as $id => $d){
				$this->players[(string) $name][(string) $id] = new JobProgress(
					(bool) ($d["active"] ?? false),
					(int) ($d["level"] ?? 0),
					(int) ($d["experience"] ?? 0),
					(float) ($d["earned"] ?? 0),
					(int) ($d["blocked-until"] ?? 0)
				);
			}
		}
	}

	/** Callers that change the returned object must call markDirty(). */
	public function get(string $player, string $job) : JobProgress{
		return $this->players[strtolower($player)][$job] ??= new JobProgress();
	}

	/** @param list<int|string> $jobs IDs of the jobs that still exist */
	public function countActive(string $player, array $jobs) : int{
		return count(array_filter(
			$jobs,
			fn(int|string $id) : bool => $this->get($player, (string) $id)->active
		));
	}

	public function markDirty() : void{
		$this->dirty = true;
	}

	public function save() : void{
		if(!$this->dirty){
			return;
		}
		$data = [];
		foreach($this->players as $name => $jobs){
			foreach($jobs as $id => $p){
				$data[$name][$id] = [
					"active" => $p->active,
					"level" => $p->level,
					"experience" => $p->experience,
					"earned" => $p->earned,
					"blocked-until" => $p->blockedUntil
				];
			}
		}
		$this->config->setAll($data);
		$this->config->save();
		$this->dirty = false;
	}
}
