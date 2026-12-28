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

/** Delegates to the active ProgressStore so backends can be swapped live during migration. */
final class SwappableProgressStore implements ProgressStore{

	public function __construct(
		private ProgressStore $store,
		private string $type
	){}

	public function getType() : string{
		return $this->type;
	}

	public function swap(ProgressStore $store, string $type) : void{
		$this->store->close();
		$this->store = $store;
		$this->type = $type;
	}

	public function load(string $player) : void{
		$this->store->load($player);
	}

	public function unload(string $player) : void{
		$this->store->unload($player);
	}

	public function get(string $player, string $job) : JobProgress{
		return $this->store->get($player, $job);
	}

	public function getOrCreate(string $player, string $job) : JobProgress{
		return $this->store->getOrCreate($player, $job);
	}

	public function countActive(string $player, array $jobs) : int{
		return $this->store->countActive($player, $jobs);
	}

	public function markDirty(string $player, string $job) : void{
		$this->store->markDirty($player, $job);
	}

	public function exportAll() : array{
		return $this->store->exportAll();
	}

	public function importAll(array $data) : void{
		$this->store->importAll($data);
	}

	public function save() : void{
		$this->store->save();
	}

	public function close() : void{
		$this->store->close();
	}
}
