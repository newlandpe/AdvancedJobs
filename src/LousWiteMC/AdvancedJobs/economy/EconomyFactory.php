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

namespace LousWiteMC\AdvancedJobs\economy;

use pocketmine\plugin\PluginManager;

/** Creates the provider chosen by the "economy" setting. */
final class EconomyFactory{

	/** setting value => plugin that must be enabled; "auto" tries them in this order */
	private const PLUGINS = [
		"economyapi" => "EconomyAPI",
		"bedrockeconomy" => "BedrockEconomy",
		"simpleeconomy" => "SimpleEconomy",
		"economyproviderapi" => "EconomyProviderAPIPlugin"
	];

	public static function create(PluginManager $plugins, string $choice, string $backend) : EconomyProvider{
		$choice = strtolower($choice);
		if($choice !== "auto" && !isset(self::PLUGINS[$choice])){
			throw new \RuntimeException("Unknown economy '$choice', use auto or one of: " . implode(", ", array_keys(self::PLUGINS)));
		}
		foreach(self::PLUGINS as $id => $name){
			if(($choice === "auto" || $choice === $id) && $plugins->getPlugin($name)?->isEnabled() === true){
				return match($id){
					"economyapi" => new EconomyApiProvider(),
					"bedrockeconomy" => new BedrockEconomyProvider(),
					"simpleeconomy" => new SimpleEconomyProvider(),
					"economyproviderapi" => new EconomyProviderApiProvider($backend)
				};
			}
		}
		throw new \RuntimeException($choice === "auto" ? "No supported economy plugin is enabled" : "Economy '$choice' is selected, but its plugin is not enabled");
	}
}
