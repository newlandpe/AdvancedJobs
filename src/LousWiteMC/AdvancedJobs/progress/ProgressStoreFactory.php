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
use poggit\libasynql\libasynql;

/** Creates the progress store chosen by the "storage" setting. */
final class ProgressStoreFactory{

	/** @var list<string> */
	public const TYPES = ["yaml", "json", "sqlite", "mysql"];

	public static function isSupported(string $type) : bool{
		return in_array(strtolower($type), ["yaml", "yml", "json", "sqlite", "sqlite3", "mysql"], true);
	}

	public static function normalizeType(mixed $config) : string{
		$raw = is_array($config) ? ($config["type"] ?? "yaml") : ($config ?? "yaml");
		$type = strtolower((string) $raw);
		return match($type){
			"yaml", "yml" => "yaml",
			"json" => "json",
			"sqlite", "sqlite3" => "sqlite",
			"mysql" => "mysql",
			default => throw new \RuntimeException("Unknown storage type '$type', use yaml, json, sqlite, or mysql")
		};
	}

	/** @param mixed $config the "storage" section of config.yml */
	public static function create(PluginBase $plugin, mixed $config) : ProgressStore{
		$type = self::normalizeType($config);
		return match($type){
			"yaml" => self::createFileStore($plugin->getDataFolder(), "players.yml", Config::YAML, true),
			"json" => self::createFileStore($plugin->getDataFolder(), "players.json", Config::JSON, false),
			"sqlite", "mysql" => self::createSqlStore($plugin, $type, $config),
			default => throw new \RuntimeException("Unknown storage type '$type', use yaml, json, sqlite, or mysql")
		};
	}

	private static function createSqlStore(PluginBase $plugin, string $type, mixed $config) : SqlProgressStore{
		$section = is_array($config) ? $config : [];
		$sqlite = is_array($section["sqlite"] ?? null) ? $section["sqlite"] : [];
		$mysql = is_array($section["mysql"] ?? null) ? $section["mysql"] : [];
		$dbConfig = [
			"type" => $type,
			"sqlite" => array_merge(["file" => "players.sqlite"], $sqlite),
			"mysql" => array_merge([
				"host" => "127.0.0.1",
				"username" => "root",
				"password" => "",
				"schema" => "advancedjobs",
				"port" => 3306
			], $mysql),
			"worker-limit" => max(1, (int) ($section["worker-limit"] ?? 1))
		];
		$connector = libasynql::create($plugin, $dbConfig, [
			"sqlite" => "database/sqlite.sql",
			"mysql" => "database/mysql.sql"
		]);
		return new SqlProgressStore($connector, $plugin->getLogger());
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
