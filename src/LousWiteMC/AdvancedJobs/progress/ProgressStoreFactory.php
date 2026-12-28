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

/** Creates the progress store chosen by the "storage" setting. */
final class ProgressStoreFactory{

	/** @var list<string> */
	public const TYPES = ["yaml", "json"];

	public static function isSupported(string $type) : bool{
		return in_array(strtolower($type), ["yaml", "yml", "json"], true);
	}

	public static function normalizeType(mixed $config) : string{
		$raw = is_array($config) ? ($config["type"] ?? "yaml") : ($config ?? "yaml");
		$type = strtolower((string) $raw);
		return match($type){
			"yaml", "yml" => "yaml",
			"json" => "json",
			default => throw new \RuntimeException("Unknown storage type '$type', use yaml or json")
		};
	}

	/** @param mixed $config the "storage" section of config.yml */
	public static function create(string $dataFolder, mixed $config) : ProgressStore{
		$type = self::normalizeType($config);
		return match($type){
			"yaml" => self::createFileStore($dataFolder, "players.yml", Config::YAML, true),
			"json" => self::createFileStore($dataFolder, "players.json", Config::JSON, false),
			default => throw new \RuntimeException("Unknown storage type '$type', use yaml or json")
		};
	}

	private static function createFileStore(string $dataFolder, string $filename, int $format, bool $migrateLegacy) : FileProgressStore{
		$file = $dataFolder . $filename;
		if($migrateLegacy){
			$oldFile = $dataFolder . "PlayerData.yml";
			if(!file_exists($file) && file_exists($oldFile)){
				rename($oldFile, $file);
			}
		}
		return new FileProgressStore(new Config($file, $format));
	}
}
