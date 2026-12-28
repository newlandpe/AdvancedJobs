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

	/** @var array<string, \Closure() : ?EconomyProvider> economies registered by other plugins */
	private static array $custom = [];

	/**
	 * Lets another plugin provide its own economy, selected with "economy: <id>" in config.yml
	 * and tried after the built-in ones by "auto". The factory returns null while the economy
	 * is unavailable. Register before AdvancedJobs enables (add it to "load-before" in plugin.yml).
	 *
	 * @param \Closure() : ?EconomyProvider $factory
	 */
	public static function register(string $id, \Closure $factory) : void{
		$id = strtolower($id);
		if($id === "auto" || $id === "" || isset(self::PLUGINS[$id])){
			throw new \InvalidArgumentException("Economy id '$id' is reserved");
		}
		if(isset(self::$custom[$id])){
			throw new \InvalidArgumentException("Economy '$id' is already registered");
		}
		self::$custom[$id] = $factory;
	}

	public static function unregister(string $id) : void{
		unset(self::$custom[strtolower($id)]);
	}

	public static function create(PluginManager $plugins, string $choice, string $backend) : EconomyProvider{
		$choice = strtolower($choice);
		if($choice !== "auto" && !isset(self::PLUGINS[$choice]) && !isset(self::$custom[$choice])){
			throw new \RuntimeException("Unknown economy '$choice', use auto or one of: " . implode(", ", array_merge(array_keys(self::PLUGINS), array_keys(self::$custom))));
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
		foreach(self::$custom as $id => $factory){
			if($choice === "auto" || $choice === $id){
				$provider = $factory();
				if($provider !== null){
					return $provider;
				}
			}
		}
		throw new \RuntimeException($choice === "auto" ? "No supported economy plugin is enabled" : "Economy '$choice' is selected, but its plugin is not enabled");
	}
}
