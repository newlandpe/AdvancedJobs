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

use LousWiteMC\AdvancedJobs\job\JobRegistry;
use LousWiteMC\AdvancedJobs\progress\ProgressStore;
use Newlandpe\Language\TranslatorInterface;
use jojoe77777\FormAPI\SimpleForm;
use pocketmine\player\Player;

/** All jobs, with a mark on the active ones. */
final class JobListForm extends SimpleForm{

	/** @param \Closure(Player, ?string) : void $onSelect receives the job ID, or null if the window was closed */
	public function __construct(Player $player, JobRegistry $jobs, ProgressStore $store, TranslatorInterface $translator, MenuIcons $icons, \Closure $onSelect){
		parent::__construct($onSelect);
		$this->setTitle($translator->translateFor($player, "forms.list_title"));
		$this->setContent($translator->translateFor($player, "forms.list_content"));
		foreach($jobs->getAll() as $job){
			$name = $jobs->getText($job, "name", $player);
			$active = $store->get($player->getName(), $job->id)->active;
			if($active){
				$name = $translator->translateFor($player, "forms.list_active", ["job" => $name]);
			}
			$icon = $active && !$icons->active->isEmpty() ? $icons->active : ButtonIcon::fromString($job->icon);
			$icon->addButton($this, $name, $job->id);
		}
	}
}
