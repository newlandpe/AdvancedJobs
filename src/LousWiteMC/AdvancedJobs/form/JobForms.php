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
		$title = $this->translator->translateFor($player, "menus.list_title");
		$form = new JobListForm($title, function(Player $player, ?string $id = null) : void{
			$job = $id === null ? null : $this->jobs->get($id);
			if($job !== null){
				$this->sendJobInfo($player, $job);
			}
		});
		foreach($this->jobs->getAll() as $job){
			$active = $this->store->get($player->getName(), $job->id)->active;
			$form->addJob($job->id, $this->jobs->getText($job, "name", $player), $active);
		}
		$player->sendForm($form);
	}

	private function sendJobInfo(Player $player, Job $job) : void{
		$progress = $this->store->get($player->getName(), $job->id);
		$left = $progress->cooldownLeft(time());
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
		$form = new JobInfoForm(
			$this->translator->translateFor($player, "menus.job_title", ["job" => $this->jobs->getText($job, "name", $player)]),
			$content,
			$this->translator->translateFor($player, $progress->active ? "menus.quit_button" : "menus.join_button"),
			$this->translator->translateFor($player, "menus.back_button"),
			function(Player $player, ?string $button = null) use ($job) : void{
				if($button === JobInfoForm::TOGGLE){
					if($this->confirmQuit && $this->store->get($player->getName(), $job->id)->active){
						$this->sendQuitConfirmation($player, $job);
					}else{
						$this->service->toggle($player, $job);
					}
				}elseif($button === JobInfoForm::BACK){
					$this->sendJobList($player);
				}
			}
		);
		$player->sendForm($form);
	}

	private function sendQuitConfirmation(Player $player, Job $job) : void{
		$player->sendForm(new QuitConfirmForm(
			$this->translator->translateFor($player, "menus.quit_title"),
			$this->translator->translateFor($player, "menus.quit_content", ["job" => $this->jobs->getText($job, "name", $player)]),
			$this->translator->translateFor($player, "menus.quit_button"),
			$this->translator->translateFor($player, "menus.back_button"),
			function(Player $player, bool $confirmed) use ($job) : void{
				if(!$confirmed){
					$this->sendJobInfo($player, $job);
				}elseif($this->store->get($player->getName(), $job->id)->active){
					$this->service->toggle($player, $job);
				}
			}
		));
	}
}
