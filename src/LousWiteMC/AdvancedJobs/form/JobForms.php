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
use Newlandpe\Language\TranslatorInterface;
use pocketmine\player\Player;

/** The forms opened by /job. */
final class JobForms{

	public function __construct(
		private JobRegistry $jobs,
		private JobService $service,
		private ProgressStore $store,
		private TranslatorInterface $translator,
		private bool $confirmQuit,
		private MenuIcons $icons,
		private int $maxJobs = 0,
		private bool $directActiveJobForm = true
	){}

	public function reload(TranslatorInterface $translator, bool $confirmQuit, MenuIcons $icons, int $maxJobs, bool $directActiveJobForm) : void{
		$this->translator = $translator;
		$this->confirmQuit = $confirmQuit;
		$this->icons = $icons;
		$this->maxJobs = $maxJobs;
		$this->directActiveJobForm = $directActiveJobForm;
	}

	public function sendJobList(Player $player) : void{
		if($this->directActiveJobForm && $this->maxJobs === 1){
			$active = $this->findActiveJobs($player);
			if(count($active) === 1){
				$this->sendJobInfo($player, $active[0], false);
				return;
			}
		}
		$player->sendForm(new JobListForm($player, $this->jobs, $this->store, $this->translator, $this->icons, function(Player $player, ?string $id = null) : void{
			$job = $id === null ? null : $this->jobs->get($id);
			if($job !== null){
				$this->sendJobInfo($player, $job);
			}
		}));
	}

	/** @return list<Job> */
	private function findActiveJobs(Player $player) : array{
		$active = [];
		foreach($this->jobs->getAll() as $job){
			if($this->store->get($player->getName(), $job->id)->active){
				$active[] = $job;
			}
		}
		return $active;
	}

	private function sendJobInfo(Player $player, Job $job, bool $showBack = true) : void{
		$progress = $this->store->get($player->getName(), $job->id);
		$player->sendForm(new JobInfoForm($player, $job, $progress, $this->jobs, $this->translator, $this->icons, function(Player $player, ?string $button = null) use ($job, $showBack) : void{
			if($button === JobInfoForm::TOGGLE){
				if($this->confirmQuit && $this->store->get($player->getName(), $job->id)->active){
					$this->sendQuitConfirmation($player, $job, $showBack);
				}else{
					$this->service->toggle($player, $job);
				}
			}elseif($button === JobInfoForm::BACK){
				$this->sendJobList($player);
			}
		}, $showBack));
	}

	private function sendQuitConfirmation(Player $player, Job $job, bool $showBack = true) : void{
		$player->sendForm(new QuitConfirmForm($player, $job, $this->jobs, $this->translator, function(Player $player, bool $confirmed) use ($job, $showBack) : void{
			if(!$confirmed){
				$this->sendJobInfo($player, $job, $showBack);
			}elseif($this->store->get($player->getName(), $job->id)->active){
				$this->service->toggle($player, $job);
			}
		}));
	}
}
