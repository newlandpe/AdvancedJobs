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

namespace LousWiteMC\AdvancedJobs\listener;

/**
 * Trigger names that other plugins fire themselves through AdvancedJobsAPI::trigger(),
 * for actions the server core has no events for (fishing, breeding, enchanting, ...).
 */
final class ExternalTriggers{

	/** @var array<string, true> */
	private static array $triggers = [];

	private function __construct(){}

	/**
	 * Declares a trigger so jobs.yml can use it. Call it before AdvancedJobs enables
	 * (add AdvancedJobs to "load-before" in your plugin.yml), otherwise jobs using it are skipped.
	 */
	public static function register(string $trigger) : void{
		$trigger = strtolower(trim($trigger));
		if($trigger === "" || self::isBuiltIn($trigger)){
			throw new \InvalidArgumentException("Trigger name '$trigger' is empty or reserved");
		}
		self::$triggers[$trigger] = true;
	}

	public static function unregister(string $trigger) : void{
		unset(self::$triggers[strtolower($trigger)]);
	}

	public static function has(string $trigger) : bool{
		return isset(self::$triggers[$trigger]);
	}

	public static function isBuiltIn(string $trigger) : bool{
		return in_array($trigger, ["block-break", "block-place", "interact", "item-use", "consume", "craft", "kill"], true);
	}
}
