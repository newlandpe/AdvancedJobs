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

namespace LousWiteMC\AdvancedJobs\form;

use jojoe77777\FormAPI\SimpleForm;
use pocketmine\player\Player;

/** All jobs, with a mark on the active ones. */
final class JobListForm extends SimpleForm{

	/** @param \Closure(Player, ?string) : void $onSelect receives the job ID, or null if the window was closed */
	public function __construct(string $title, \Closure $onSelect){
		parent::__construct($onSelect);
		$this->setTitle($title);
	}

	public function addJob(string $id, string $name, bool $active) : void{
		$this->addButton($name, $active ? self::IMAGE_TYPE_PATH : -1, $active ? "textures/ui/confirm" : "", $id);
	}
}
