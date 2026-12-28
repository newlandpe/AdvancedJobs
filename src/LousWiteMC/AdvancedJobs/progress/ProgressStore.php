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

/** Storage backend for player job progress. */
interface ProgressStore{

	/** Loads a player's progress into memory (e.g. on login). */
	public function load(string $player) : void;

	/** Flushes and releases a player's cached progress (e.g. on quit). */
	public function unload(string $player) : void;

	/** Read-only lookup; returns a default JobProgress without storing it if absent. */
	public function get(string $player, string $job) : JobProgress;

	/** Returns the stored progress, creating it if absent. Callers that change it must call markDirty(). */
	public function getOrCreate(string $player, string $job) : JobProgress;

	/** @param list<int|string> $jobs IDs of the jobs that still exist */
	public function countActive(string $player, array $jobs) : int;

	/** Marks a player's entry for the given job as modified and needing persistence. */
	public function markDirty(string $player, string $job) : void;

	/** @return array<string, array<string, JobProgress>> */
	public function exportAll() : array;

	/** @param array<string, array<string, JobProgress>> $data */
	public function importAll(array $data) : void;

	/** Persists pending changes. */
	public function save() : void;

	/** Flushes pending changes and releases underlying resources (e.g. on plugin disable). */
	public function close() : void;
}
