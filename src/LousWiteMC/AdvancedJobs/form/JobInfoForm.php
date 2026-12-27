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

/** Details of one job, with buttons to join or quit it and to go back. */
final class JobInfoForm extends SimpleForm{

	public const TOGGLE = "toggle";
	public const BACK = "back";

	/** @param \Closure(Player, ?string) : void $onSelect receives TOGGLE, BACK, or null if the window was closed */
	public function __construct(string $title, string $content, string $toggleText, string $backText, \Closure $onSelect){
		parent::__construct($onSelect);
		$this->setTitle($title);
		$this->setContent($content);
		$this->addButton($toggleText, self::IMAGE_TYPE_PATH, "textures/ui/confirm", self::TOGGLE);
		$this->addButton($backText, self::IMAGE_TYPE_PATH, "textures/ui/arrow_left", self::BACK);
	}
}
