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

use AxolotlBucketLabs\EconomyProviderAPI\EconomyProvider as Backend;
use AxolotlBucketLabs\EconomyProviderAPI\EconomyProviderAPI;
use pocketmine\player\Player;

/** Delegates to EconomyProviderAPI, loaded by its companion plugin. */
final class EconomyProviderApiProvider implements EconomyProvider{

	private Backend $backend;

	public function __construct(string $backend){
		EconomyProviderAPI::init();
		$this->backend = EconomyProviderAPI::getProvider($backend);
	}

	public function getDecimals() : int{
		//its other backends take whole amounts, or refuse some cents
		return $this->backend->getName() === "EconomyAPI" ? 2 : 0;
	}

	public function addMoney(Player $player, float $amount, \Closure $callback) : void{
		$this->backend->addMoney($player, $amount, $callback);
	}
}
