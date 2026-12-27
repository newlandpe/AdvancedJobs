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

namespace LousWiteMC\AdvancedJobs;

use jojoe77777\FormAPI\SimpleForm;
use LousWiteMC\AdvancedJobs\command\JobCommand;
use LousWiteMC\AdvancedJobs\economy\EconomyFactory;
use LousWiteMC\AdvancedJobs\economy\Payroll;
use LousWiteMC\AdvancedJobs\job\Job;
use LousWiteMC\AdvancedJobs\job\JobRegistry;
use LousWiteMC\AdvancedJobs\job\JobService;
use LousWiteMC\AdvancedJobs\listener\EventListener;
use LousWiteMC\AdvancedJobs\progress\ProgressStore;
use Newlandpe\Language\PluginTranslator;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\scheduler\ClosureTask;
use pocketmine\utils\Config;

class Main extends PluginBase{

	private JobRegistry $jobs;
	private ProgressStore $store;
	private PluginTranslator $translator;
	private Config $settings;
	private JobService $service;

	protected function onEnable() : void{
		foreach(["Jobs.yml", "Settings.yml", "languages/en_US.yml", "languages/uk_UA.yml"] as $file){
			$this->saveResource($file);
		}
		$this->settings = new Config($this->getDataFolder() . "Settings.yml", Config::YAML);
		$this->translator = PluginTranslator::fromDirectory(
			$this,
			$this->getDataFolder() . "languages",
			defaultLocale: (string) $this->settings->get("language", "en_US")
		);
		$payroll = new Payroll(EconomyFactory::create(
			$this->getServer()->getPluginManager(),
			(string) $this->settings->get("economy", "auto"),
			(string) $this->settings->get("economyproviderapi-backend", "xp")
		));
		$this->store = new ProgressStore(new Config($this->getDataFolder() . "PlayerData.yml", Config::YAML));
		$this->jobs = new JobRegistry($this->translator);
		$this->service = new JobService($this->jobs, $this->store, $payroll, $this->translator, $this->settings);
		$listener = new EventListener($this, $this->service);
		$this->jobs->load(
			(new Config($this->getDataFolder() . "Jobs.yml", Config::YAML))->getAll(),
			$listener->register(...),
			$this->getLogger()
		);
		$this->getServer()->getCommandMap()->register($this->getName(), new JobCommand($this));

		$this->getScheduler()->scheduleRepeatingTask(new ClosureTask(fn() => $this->store->save()), 20 * 60);
	}

	protected function onDisable() : void{
		if(isset($this->store)){
			$this->store->save();
		}
	}

	/** @param array<string, string|int|float> $args */
	public function translate(?CommandSender $sender, string $key, array $args = []) : string{
		return $this->translator->translateFor($sender, $key, $args);
	}

	public function sendJobList(Player $player) : void{
		$form = new SimpleForm(function(Player $player, ?string $id = null) : void{
			$job = $id === null ? null : $this->jobs->get($id);
			if($job !== null){
				$this->sendJobInfo($player, $job);
			}
		});
		$form->setTitle($this->translate($player, "menus.list_title"));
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
				$this->service->toggle($player, $job);
			}elseif($button === "back"){
				$this->sendJobList($player);
			}
		});
		$form->setTitle($this->translate($player, "menus.job_title", ["job" => $this->jobs->getText($job, "name", $player)]));

		$content = $this->translate($player, "menus.job_content", [
			"info" => $this->jobs->getText($job, "information", $player),
			"level" => $progress->level,
			"max_level" => $job->maxLevel,
			"multiplier" => round($job->multiplier($progress->level), 2),
			"experience" => $progress->level >= $job->maxLevel ? "-" : $progress->experience . "/" . $job->experienceFor($progress->level)
		]);
		if($job->limit > 0){
			$content .= "\n\n" . $this->translate($player, "menus.job_limit", [
				"earned" => round($progress->earned, 2),
				"limit" => $job->limit,
				"minutes" => intdiv($job->cooldown, 60)
			]);
			if($left > 0){
				$content .= "\n" . $this->translate($player, "menus.job_blocked", ["minutes" => (int) ceil($left / 60)]);
			}
		}
		$form->setContent($content);
		$form->addButton($this->translate($player, $progress->active ? "menus.quit_button" : "menus.join_button"), SimpleForm::IMAGE_TYPE_PATH, "textures/ui/confirm", "toggle");
		$form->addButton($this->translate($player, "menus.back_button"), SimpleForm::IMAGE_TYPE_PATH, "textures/ui/arrow_left", "back");
		$player->sendForm($form);
	}
}
