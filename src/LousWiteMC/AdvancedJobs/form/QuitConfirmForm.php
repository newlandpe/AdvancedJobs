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

use LousWiteMC\AdvancedJobs\job\Job;
use LousWiteMC\AdvancedJobs\job\JobRegistry;
use Newlandpe\Language\TranslatorInterface;
use jojoe77777\FormAPI\ModalForm;
use pocketmine\player\Player;

/** Asks a player to confirm quitting a job. */
final class QuitConfirmForm extends ModalForm{

	/** @param \Closure(Player, bool) : void $onAnswer is not called if the window was closed */
	public function __construct(Player $player, Job $job, JobRegistry $jobs, TranslatorInterface $translator, \Closure $onAnswer){
		parent::__construct($onAnswer);
		$this->setTitle($translator->translateFor($player, "forms.quit_title"));
		$this->setContent($translator->translateFor($player, "forms.quit_content", ["job" => $jobs->getText($job, "name", $player)]));
		$this->setButton1($translator->translateFor($player, "forms.quit_button"));
		$this->setButton2($translator->translateFor($player, "forms.back_button"));
	}

	/** @param mixed $data */
	public function handleResponse(Player $player, $data) : void{
		//a closed window sends null, which ModalForm rejects with a critical error
		if($data !== null){
			parent::handleResponse($player, $data);
		}
	}
}
