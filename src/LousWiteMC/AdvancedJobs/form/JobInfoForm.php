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
use LousWiteMC\AdvancedJobs\progress\JobProgress;
use Newlandpe\Language\TranslatorInterface;
use jojoe77777\FormAPI\SimpleForm;
use pocketmine\player\Player;

/** Details of one job, with buttons to join or quit it and to go back. */
final class JobInfoForm extends SimpleForm{

	public const TOGGLE = "toggle";
	public const BACK = "back";

	/** @param \Closure(Player, ?string) : void $onSelect receives TOGGLE, BACK, or null if the window was closed */
	public function __construct(Player $player, Job $job, JobProgress $progress, JobRegistry $jobs, TranslatorInterface $translator, MenuIcons $icons, \Closure $onSelect, bool $showBack = true){
		parent::__construct($onSelect);
		$this->setTitle($translator->translateFor($player, "forms.job_title", ["job" => $jobs->getText($job, "name", $player)]));

		$content = $translator->translateFor($player, "forms.job_content", [
			"info" => $jobs->getText($job, "information", $player),
			"level" => $progress->level,
			"max_level" => $job->maxLevel,
			"multiplier" => round($job->multiplier($progress->level), 2),
			"experience" => $progress->level >= $job->maxLevel ? "-" : $progress->experience . "/" . $job->experienceFor($progress->level)
		]);
		$payout = $job->payoutRange($progress->level);
		if($payout !== null){
			[$min, $max] = $payout;
			$content .= "\n" . ($min === $max
				? $translator->translateFor($player, "forms.job_payout", ["money" => $min])
				: $translator->translateFor($player, "forms.job_payout_range", ["min" => $min, "max" => $max])
			);
		}
		if($progress->level < $job->maxLevel){
			$nextLevel = $progress->level + 1;
			$levelUpMoney = round($job->levelUpMoney($nextLevel), 2);
			if($levelUpMoney > 0.0){
				$content .= "\n" . $translator->translateFor($player, "forms.job_level_up_money", [
					"level" => $nextLevel,
					"money" => $levelUpMoney
				]);
			}
		}
		if($job->limit > 0){
			$content .= "\n\n" . $translator->translateFor($player, "forms.job_limit", [
				"earned" => round($progress->earned, 2),
				"limit" => $job->limit,
				"minutes" => intdiv($job->cooldown, 60)
			]);
			$left = $progress->cooldownLeft(time());
			if($left > 0){
				$content .= "\n" . $translator->translateFor($player, "forms.job_blocked", ["minutes" => (int) ceil($left / 60)]);
			}
		}
		$this->setContent($content);

		$toggleIcon = $progress->active ? $icons->quit : $icons->join;
		$toggleIcon->addButton($this, $translator->translateFor($player, $progress->active ? "forms.quit_button" : "forms.join_button"), self::TOGGLE);
		if($showBack){
			$icons->back->addButton($this, $translator->translateFor($player, "forms.back_button"), self::BACK);
		}
	}
}
