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
use LousWiteMC\AdvancedJobs\job\JobAction;
use LousWiteMC\AdvancedJobs\listener\EventListener;
use LousWiteMC\AdvancedJobs\progress\JobProgress;
use LousWiteMC\AdvancedJobs\progress\ProgressStore;
use Newlandpe\Language\PluginTranslator;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\scheduler\ClosureTask;
use pocketmine\utils\Config;

class Main extends PluginBase{

	/** @var array<string, Job> */
	private array $jobs = [];
	private ProgressStore $store;
	private PluginTranslator $translator;
	private Config $settings;
	private Payroll $payroll;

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
		$this->payroll = new Payroll(EconomyFactory::create(
			$this->getServer()->getPluginManager(),
			(string) $this->settings->get("economy", "auto"),
			(string) $this->settings->get("economyproviderapi-backend", "xp")
		));
		$this->store = new ProgressStore(new Config($this->getDataFolder() . "PlayerData.yml", Config::YAML));
		$this->loadJobs();
		$this->getServer()->getCommandMap()->register($this->getName(), new JobCommand($this));

		$this->getScheduler()->scheduleRepeatingTask(new ClosureTask(fn() => $this->store->save()), 20 * 60);
	}

	protected function onDisable() : void{
		if(isset($this->store)){
			$this->store->save();
		}
	}

	private function loadJobs() : void{
		$listener = new EventListener($this);
		foreach((new Config($this->getDataFolder() . "Jobs.yml", Config::YAML))->getAll() as $id => $data){
			try{
				if(!is_array($data)){
					throw new \InvalidArgumentException("A job must be a section");
				}
				$job = Job::fromArray((string) $id, $data);
				foreach($job->actions as $action){
					$listener->register($action->trigger);
				}
				$this->jobs[$job->id] = $job;
			}catch(\InvalidArgumentException $e){
				$this->getLogger()->error("Jobs.yml: job '$id' skipped: " . $e->getMessage());
			}
		}
		if($this->jobs === []){
			$this->getLogger()->warning("No jobs loaded. If Jobs.yml is from an older version, delete it to get the new format.");
		}
	}

	/** @param array<string, string|int|float> $args */
	public function translate(?CommandSender $sender, string $key, array $args = []) : string{
		return $this->translator->translateFor($sender, $key, $args);
	}

	private function getJobText(Job $job, string $field, Player $player) : string{
		$fixed = $field === "name" ? $job->name : $job->information;
		if($fixed !== null){
			return $fixed;
		}
		$key = "jobs." . $job->id . "." . $field;
		foreach([$player->getLocale(), $this->translator->getDefaultLocale()] as $locale){
			if($this->translator->hasTranslation($locale, $key)){
				return $this->translator->translate($locale, $key);
			}
		}
		return $field === "name" ? $job->id : "";
	}

	/**
	 * Pays every active job of the player that has a matching action.
	 *
	 * @param list<string> $targets names of the block, item or entity involved
	 */
	public function handleTrigger(Player $player, string $trigger, array $targets, bool $ripe = true) : void{
		if($player->isCreative() && !$this->settings->get("allow-creative", false)){
			return;
		}
		if(in_array($player->getWorld()->getDisplayName(), (array) $this->settings->get("disabled-worlds", $this->settings->get("Debug-Worlds", [])), true)){
			return;
		}
		foreach($this->jobs as $job){
			$progress = $this->store->get($player->getName(), $job->id);
			if(!$progress->active){
				continue;
			}
			foreach($job->actions as $action){
				if($action->trigger === $trigger && (!$action->ripe || $ripe) && $action->matches($targets)){
					$this->reward($player, $job, $progress, $action);
					break;
				}
			}
		}
	}

	private function reward(Player $player, Job $job, JobProgress $progress, JobAction $action) : void{
		$now = time();
		$wasBlocked = $progress->cooldownLeft($now) > 0;
		$money = $progress->earn($job, $action->money, $now);
		$leveledUp = $progress->addExperience($job, $action->experience);
		$this->store->markDirty();

		$name = $this->getJobText($job, "name", $player);
		if($money > 0){
			$this->payroll->pay($player, $money, function(bool $success, float $paid) use ($player, $job, $progress, $money, $name) : void{
				if(!$success){
					$progress->refund($job, $money);
					$this->store->markDirty();
				}elseif($paid > 0 && $player->isConnected()){
					$player->sendPopup($this->translate($player, "messages.reward", ["job" => $name, "money" => $paid]));
				}
			});
		}
		if($leveledUp){
			$player->sendMessage($this->translate($player, "messages.level_up", ["job" => $name, "level" => $progress->level]));
		}
		if(!$wasBlocked && $progress->cooldownLeft($now) > 0){
			$player->sendMessage($this->translate($player, "messages.limit_reached", ["job" => $name, "minutes" => intdiv($job->cooldown, 60)]));
		}
	}

	public function sendJobList(Player $player) : void{
		$form = new SimpleForm(function(Player $player, ?string $id = null) : void{
			if($id !== null && isset($this->jobs[$id])){
				$this->sendJobInfo($player, $this->jobs[$id]);
			}
		});
		$form->setTitle($this->translate($player, "menus.list_title"));
		foreach($this->jobs as $job){
			$active = $this->store->get($player->getName(), $job->id)->active;
			$form->addButton(
				$this->getJobText($job, "name", $player),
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
				$this->toggleJob($player, $job);
			}elseif($button === "back"){
				$this->sendJobList($player);
			}
		});
		$form->setTitle($this->translate($player, "menus.job_title", ["job" => $this->getJobText($job, "name", $player)]));

		$content = $this->translate($player, "menus.job_content", [
			"info" => $this->getJobText($job, "information", $player),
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

	private function toggleJob(Player $player, Job $job) : void{
		$progress = $this->store->get($player->getName(), $job->id);
		$max = (int) $this->settings->get("max-jobs", 0);
		if(!$progress->active && $max > 0 && $this->store->countActive($player->getName(), array_keys($this->jobs)) >= $max){
			$player->sendMessage($this->translate($player, "messages.too_many_jobs", ["max" => $max]));
			return;
		}
		$progress->active = !$progress->active;
		$this->store->markDirty();
		$player->sendMessage($this->translate($player, $progress->active ? "messages.joined" : "messages.quit", ["job" => $this->getJobText($job, "name", $player)]));
	}
}
