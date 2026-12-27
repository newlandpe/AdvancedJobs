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

use jojoe77777\FormAPI\ModalForm;
use jojoe77777\FormAPI\SimpleForm;
use LousWiteMC\AdvancedJobs\job\Job;
use LousWiteMC\AdvancedJobs\job\JobRegistry;
use LousWiteMC\AdvancedJobs\job\JobService;
use LousWiteMC\AdvancedJobs\progress\ProgressStore;
use Newlandpe\Language\PluginTranslator;
use pocketmine\player\Player;

/** The forms opened by /job. */
final class JobForms{

	public function __construct(
		private JobRegistry $jobs,
		private JobService $service,
		private ProgressStore $store,
		private PluginTranslator $translator,
		private bool $confirmQuit
	){}

	public function sendJobList(Player $player) : void{
		$form = new SimpleForm(function(Player $player, ?string $id = null) : void{
			$job = $id === null ? null : $this->jobs->get($id);
			if($job !== null){
				$this->sendJobInfo($player, $job);
			}
		});
		$form->setTitle($this->translator->translateFor($player, "menus.list_title"));
		foreach($this->jobs->getAll() as $job){
			$active = $this->store->get($player->getName(), $job->id)->active;
			$form->addButton(
				$this->jobs->getText($job, "name", $player),
				$active ? SimpleForm::IMAGE_TYPE_PATH : -1,
				$active ? "textures/ui/confirm" : "",
				$job->id
			);
		}
		$player->sendForm($form);
	}

	private function sendJobInfo(Player $player, Job $job) : void{
		$progress = $this->store->get($player->getName(), $job->id);
		$left = $progress->cooldownLeft(time());
		$form = new SimpleForm(function(Player $player, ?string $button = null) use ($job) : void{
			if($button === "toggle"){
				if($this->confirmQuit && $this->store->get($player->getName(), $job->id)->active){
					$this->sendQuitConfirmation($player, $job);
				}else{
					$this->service->toggle($player, $job);
				}
			}elseif($button === "back"){
				$this->sendJobList($player);
			}
		});
		$form->setTitle($this->translator->translateFor($player, "menus.job_title", ["job" => $this->jobs->getText($job, "name", $player)]));

		$content = $this->translator->translateFor($player, "menus.job_content", [
			"info" => $this->jobs->getText($job, "information", $player),
			"level" => $progress->level,
			"max_level" => $job->maxLevel,
			"multiplier" => round($job->multiplier($progress->level), 2),
			"experience" => $progress->level >= $job->maxLevel ? "-" : $progress->experience . "/" . $job->experienceFor($progress->level)
		]);
		if($job->limit > 0){
			$content .= "\n\n" . $this->translator->translateFor($player, "menus.job_limit", [
				"earned" => round($progress->earned, 2),
				"limit" => $job->limit,
				"minutes" => intdiv($job->cooldown, 60)
			]);
			if($left > 0){
				$content .= "\n" . $this->translator->translateFor($player, "menus.job_blocked", ["minutes" => (int) ceil($left / 60)]);
			}
		}
		$form->setContent($content);
		$form->addButton($this->translator->translateFor($player, $progress->active ? "menus.quit_button" : "menus.join_button"), SimpleForm::IMAGE_TYPE_PATH, "textures/ui/confirm", "toggle");
		$form->addButton($this->translator->translateFor($player, "menus.back_button"), SimpleForm::IMAGE_TYPE_PATH, "textures/ui/arrow_left", "back");
		$player->sendForm($form);
	}

	private function sendQuitConfirmation(Player $player, Job $job) : void{
		$onResponse = function(Player $player, ?bool $confirmed = null) use ($job) : void{
			if($confirmed === null){
				return; //the window was closed
			}
			if(!$confirmed){
				$this->sendJobInfo($player, $job);
			}elseif($this->store->get($player->getName(), $job->id)->active){
				$this->service->toggle($player, $job);
			}
		};
		//FormAPI rejects the null sent when a player closes the window, which would log a critical error
		$form = new class($onResponse) extends ModalForm{
			/** @param mixed $data */
			public function processData(&$data) : void{
				if($data !== null){
					parent::processData($data);
				}
			}
		};
		$name = $this->jobs->getText($job, "name", $player);
		$form->setTitle($this->translator->translateFor($player, "menus.quit_title"));
		$form->setContent($this->translator->translateFor($player, "menus.quit_content", ["job" => $name]));
		$form->setButton1($this->translator->translateFor($player, "menus.quit_button"));
		$form->setButton2($this->translator->translateFor($player, "menus.back_button"));
		$player->sendForm($form);
	}
}
