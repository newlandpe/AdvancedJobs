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
		private bool $confirmQuit,
		private MenuIcons $icons
	){}

	public function sendJobList(Player $player) : void{
		$player->sendForm(new JobListForm($player, $this->jobs, $this->store, $this->translator, function(Player $player, ?string $id = null) : void{
			$job = $id === null ? null : $this->jobs->get($id);
			if($job !== null){
				$this->sendJobInfo($player, $job);
			}
		}));
	}

	public function sendJobInfo(Player $player, Job $job) : void{
		$progress = $this->store->get($player->getName(), $job->id);
		$player->sendForm(new JobInfoForm($player, $job, $progress, $this->jobs, $this->translator, $this->icons, function(Player $player, ?string $button = null) use ($job) : void{
			if($button === JobInfoForm::TOGGLE){
				if($this->store->get($player->getName(), $job->id)->active){
					$this->quit($player, $job);
				}else{
					$this->service->toggle($player, $job);
				}
			}elseif($button === JobInfoForm::BACK){
				$this->sendJobList($player);
			}
		}));
	}

	/** Quits an active job, asking for confirmation first if the settings require it. */
	public function quit(Player $player, Job $job) : void{
		if($this->confirmQuit){
			$this->sendQuitConfirmation($player, $job);
		}else{
			$this->service->toggle($player, $job);
		}
	}

	private function sendQuitConfirmation(Player $player, Job $job) : void{
		$player->sendForm(new QuitConfirmForm($player, $job, $this->jobs, $this->translator, function(Player $player, bool $confirmed) use ($job) : void{
			if(!$confirmed){
				$this->sendJobInfo($player, $job);
			}elseif($this->store->get($player->getName(), $job->id)->active){
				$this->service->toggle($player, $job);
			}
		}));
	}
}
