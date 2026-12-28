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

namespace LousWiteMC\AdvancedJobs\event;

use LousWiteMC\AdvancedJobs\job\Job;
use LousWiteMC\AdvancedJobs\job\JobAction;
use pocketmine\event\Cancellable;
use pocketmine\event\CancellableTrait;
use pocketmine\player\Player;

/** Called before a job reward is applied; money and experience can be modified. */
final class JobRewardEvent extends JobEvent implements Cancellable{
	use CancellableTrait;

	public function __construct(
		Player $player,
		Job $job,
		private JobAction $action,
		private float $money,
		private int $experience
	){
		parent::__construct($player, $job);
	}

	public function getAction() : JobAction{
		return $this->action;
	}

	public function getMoney() : float{
		return $this->money;
	}

	public function setMoney(float $money) : void{
		$this->money = max(0.0, $money);
	}

	public function getExperience() : int{
		return $this->experience;
	}

	public function setExperience(int $experience) : void{
		$this->experience = max(0, $experience);
	}
}
