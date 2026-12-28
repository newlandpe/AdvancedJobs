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

use pocketmine\utils\Config;

/** Persists player progress in a PocketMine Config file (YAML or JSON). */
final class FileProgressStore implements ProgressStore{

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
				$progress = new JobProgress(
					(bool) ($d["active"] ?? false),
					(int) ($d["level"] ?? 0),
					(int) ($d["experience"] ?? 0),
					(float) ($d["earned"] ?? 0),
					(int) ($d["blocked-until"] ?? 0)
				);
				if($progress->isDefault()){
					$this->dirty = true;
					continue;
				}
				$this->players[(string) $name][(string) $id] = $progress;
			}
		}
	}

	public function load(string $player) : void{
		//all data is already loaded from the file in the constructor
	}

	public function unload(string $player) : void{
		//kept in memory until save() writes the full file
	}

	public function get(string $player, string $job) : JobProgress{
		return $this->players[strtolower($player)][$job] ?? new JobProgress();
	}

	public function getOrCreate(string $player, string $job) : JobProgress{
		return $this->players[strtolower($player)][$job] ??= new JobProgress();
	}

	public function countActive(string $player, array $jobs) : int{
		$key = strtolower($player);
		$count = 0;
		foreach($jobs as $id){
			if(isset($this->players[$key][(string) $id]) && $this->players[$key][(string) $id]->active){
				$count++;
			}
		}
		return $count;
	}

	public function markDirty(string $player, string $job) : void{
		$key = strtolower($player);
		if(isset($this->players[$key][$job]) && $this->players[$key][$job]->isDefault()){
			unset($this->players[$key][$job]);
			if($this->players[$key] === []){
				unset($this->players[$key]);
			}
		}
		$this->dirty = true;
	}

	public function exportAll() : array{
		$copy = [];
		foreach($this->players as $name => $jobs){
			foreach($jobs as $id => $p){
				if($p->isDefault()){
					continue;
				}
				$copy[$name][$id] = clone $p;
			}
		}
		return $copy;
	}

	public function importAll(array $data) : void{
		$this->players = [];
		foreach($data as $name => $jobs){
			foreach($jobs as $id => $p){
				if($p->isDefault()){
					continue;
				}
				$this->players[strtolower((string) $name)][(string) $id] = clone $p;
			}
		}
		$this->dirty = true;
		$this->save();
	}

	public function save() : void{
		if(!$this->dirty){
			return;
		}
		$data = [];
		foreach($this->players as $name => $jobs){
			foreach($jobs as $id => $p){
				if($p->isDefault()){
					continue;
				}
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

	public function close() : void{
		$this->save();
	}
}
