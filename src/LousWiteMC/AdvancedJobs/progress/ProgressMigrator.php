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

use pocketmine\plugin\PluginBase;
use pocketmine\utils\Config;

/** Exports progress from the active backend into another backend and swaps it live. */
final class ProgressMigrator{

	public function __construct(
		private PluginBase $plugin,
		private SwappableProgressStore $store,
		private Config $settings
	){}

	public function getCurrentType() : string{
		return $this->store->getType();
	}

	/** @return array{from: string, to: string, players: int, entries: int} */
	public function migrate(string $target) : array{
		$to = ProgressStoreFactory::normalizeType($target);
		$from = $this->store->getType();
		if($from === $to){
			throw new \InvalidArgumentException("Storage is already using '$to'");
		}

		$this->store->save();
		$data = $this->store->exportAll();
		$targetConfig = $this->settings->get("storage", []);
		$targetConfig = is_array($targetConfig) ? $targetConfig : [];
		$targetConfig["type"] = $to;
		$targetStore = ProgressStoreFactory::create($this->plugin, $targetConfig);
		try{
			$targetStore->importAll($data);
		}catch(\Throwable $e){
			$targetStore->close();
			throw $e;
		}
		$this->store->swap($targetStore, $to);
		foreach($this->plugin->getServer()->getOnlinePlayers() as $player){
			$this->store->load($player->getName());
		}
		$this->updateConfigType($to);

		$players = count($data);
		$entries = 0;
		foreach($data as $jobs){
			$entries += count($jobs);
		}
		return [
			"from" => $from,
			"to" => $to,
			"players" => $players,
			"entries" => $entries
		];
	}

	private function updateConfigType(string $target) : void{
		$path = $this->plugin->getDataFolder() . "config.yml";
		$raw = file_get_contents($path);
		if($raw !== false){
			$updated = preg_replace('/(^storage:[ \t]*\r?\n(?:[ \t]+[^\r\n]*\r?\n)*?[ \t]+type:[ \t]*)([^\s#]+)/m', '${1}' . $target, $raw, 1, $count);
			if($updated !== null && $count > 0){
				file_put_contents($path, $updated);
				$this->settings->reload();
				return;
			}
			$updated = preg_replace('/(^storage:[ \t]*)([^\s#\r\n]+)/m', '${1}' . $target, $raw, 1, $count);
			if($updated !== null && $count > 0){
				file_put_contents($path, $updated);
				$this->settings->reload();
				return;
			}
			file_put_contents($path, rtrim($raw) . "\n\nstorage:\n  type: " . $target . "\n");
			$this->settings->reload();
			return;
		}
		$this->settings->setNested("storage.type", $target);
		$this->settings->save();
	}
}
