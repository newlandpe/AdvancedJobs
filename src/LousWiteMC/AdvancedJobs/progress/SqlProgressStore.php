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

use poggit\libasynql\DataConnector;
use poggit\libasynql\SqlError;

/** Persists player progress asynchronously in SQLite or MySQL via libasynql. */
final class SqlProgressStore implements ProgressStore{

	/** @var array<string, array<string, JobProgress>> */
	private array $players = [];
	/** @var array<string, array<string, true>> */
	private array $dirty = [];
	/** @var array<string, true> */
	private array $online = [];

	public function __construct(
		private DataConnector $database,
		private \Logger $logger
	){
		$initError = null;
		$this->database->executeGeneric("jobs.init", [], null, static function(SqlError $error) use (&$initError) : void{
			$initError = $error;
		});
		$this->database->waitAll();
		if($initError !== null){
			throw $initError;
		}
	}

	public function load(string $player) : void{
		$key = strtolower($player);
		$this->online[$key] = true;
		$this->database->executeSelect("jobs.load_player", ["player" => $key], function(array $rows) use ($key) : void{
			if(!isset($this->online[$key])){
				return;
			}
			foreach($rows as $row){
				if(!is_array($row)){
					continue;
				}
				$jobId = (string) ($row["job"] ?? "");
				if($jobId === "" || isset($this->dirty[$key][$jobId])){
					continue;
				}
				$progress = self::rowToProgress($row);
				if($progress->isDefault()){
					continue;
				}
				$this->players[$key][$jobId] = $progress;
			}
		}, $this->onError(...));
	}

	public function unload(string $player) : void{
		$key = strtolower($player);
		unset($this->online[$key]);
		if(isset($this->dirty[$key])){
			foreach($this->dirty[$key] as $id => $_){
				$this->flushRow($key, $id);
			}
		}
		unset($this->dirty[$key], $this->players[$key]);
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
		$this->dirty[strtolower($player)][$job] = true;
	}

	public function exportAll() : array{
		$this->save();
		$this->database->waitAll();
		$exported = [];
		$error = null;
		$this->database->executeSelect("jobs.load_all", [], static function(array $rows) use (&$exported) : void{
			foreach($rows as $row){
				if(!is_array($row)){
					continue;
				}
				$player = strtolower((string) ($row["player"] ?? ""));
				$job = (string) ($row["job"] ?? "");
				if($player !== "" && $job !== ""){
					$progress = self::rowToProgress($row);
					if(!$progress->isDefault()){
						$exported[$player][$job] = $progress;
					}
				}
			}
		}, static function(SqlError $e) use (&$error) : void{
			$error = $e;
		});
		$this->database->waitAll();
		if($error !== null){
			throw $error;
		}
		return $exported;
	}

	public function importAll(array $data) : void{
		$error = null;
		$onError = static function(SqlError $e) use (&$error) : void{
			$error ??= $e;
		};
		$this->database->executeGeneric("jobs.clear", [], null, $onError);
		$this->players = [];
		$this->dirty = [];
		foreach($data as $name => $jobs){
			$key = strtolower((string) $name);
			foreach($jobs as $id => $progress){
				if($progress->isDefault()){
					continue;
				}
				$jobId = (string) $id;
				$this->writeRow($key, $jobId, $progress, $onError);
				if(isset($this->online[$key])){
					$this->players[$key][$jobId] = clone $progress;
				}
			}
		}
		$this->database->waitAll();
		if($error !== null){
			throw $error;
		}
	}

	public function save() : void{
		foreach($this->dirty as $name => $jobs){
			foreach($jobs as $id => $_){
				$this->flushRow($name, $id);
			}
		}
		$this->dirty = [];
	}

	public function close() : void{
		$this->save();
		$this->database->waitAll();
		$this->database->close();
	}

	private function flushRow(string $player, string $job) : void{
		if(!isset($this->players[$player][$job]) || $this->players[$player][$job]->isDefault()){
			$this->deleteRow($player, $job);
			unset($this->players[$player][$job]);
			if(isset($this->players[$player]) && $this->players[$player] === []){
				unset($this->players[$player]);
			}
			return;
		}
		$this->writeRow($player, $job, $this->players[$player][$job]);
	}

	/** @param ?\Closure(SqlError) : void $onError */
	private function deleteRow(string $player, string $job, ?\Closure $onError = null) : void{
		$this->database->executeChange("jobs.delete", [
			"player" => $player,
			"job" => $job
		], null, $onError ?? $this->onError(...));
	}

	/** @param ?\Closure(SqlError) : void $onError */
	private function writeRow(string $player, string $job, JobProgress $progress, ?\Closure $onError = null) : void{
		$this->database->executeChange("jobs.save", [
			"player" => $player,
			"job" => $job,
			"active" => $progress->active ? 1 : 0,
			"level" => $progress->level,
			"experience" => $progress->experience,
			"earned" => $progress->earned,
			"blocked_until" => $progress->blockedUntil
		], null, $onError ?? $this->onError(...));
	}

	private function onError(SqlError $error) : void{
		$this->logger->error("Database error: " . $error->getMessage());
	}

	/** @param array<mixed, mixed> $row */
	private static function rowToProgress(array $row) : JobProgress{
		return new JobProgress(
			(bool) ($row["active"] ?? false),
			(int) ($row["level"] ?? 0),
			(int) ($row["experience"] ?? 0),
			(float) ($row["earned"] ?? 0),
			(int) ($row["blocked_until"] ?? 0)
		);
	}
}
