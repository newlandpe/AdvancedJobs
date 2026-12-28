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

use Ifera\ScoreHud\ScoreHud;
use LousWiteMC\AdvancedJobs\command\JobCommand;
use LousWiteMC\AdvancedJobs\economy\EconomyFactory;
use LousWiteMC\AdvancedJobs\economy\Payroll;
use LousWiteMC\AdvancedJobs\form\JobForms;
use LousWiteMC\AdvancedJobs\form\MenuIcons;
use LousWiteMC\AdvancedJobs\i18n\PrefixedTranslator;
use LousWiteMC\AdvancedJobs\job\JobRegistry;
use LousWiteMC\AdvancedJobs\job\JobService;
use LousWiteMC\AdvancedJobs\listener\EventListener;
use LousWiteMC\AdvancedJobs\listener\ScoreHudListener;
use LousWiteMC\AdvancedJobs\progress\ProgressMigrator;
use LousWiteMC\AdvancedJobs\progress\ProgressStore;
use LousWiteMC\AdvancedJobs\progress\ProgressStoreFactory;
use LousWiteMC\AdvancedJobs\progress\SwappableProgressStore;
use Newlandpe\Language\PluginTranslator;
use pocketmine\event\EventPriority;
use pocketmine\event\player\PlayerLoginEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\plugin\PluginBase;
use pocketmine\scheduler\ClosureTask;
use pocketmine\utils\Config;

class Main extends PluginBase{

	private static ?self $instance = null;

	private ?AdvancedJobsAPI $api = null;
	private JobRegistry $jobs;
	private ProgressStore $store;
	private PrefixedTranslator $translator;
	private Config $settings;
	private Payroll $payroll;
	private JobService $service;
	private EventListener $eventListener;
	private JobForms $forms;
	private JobCommand $command;
	private ?ScoreHudListener $scoreHud = null;

	public static function getInstance() : ?self{
		return self::$instance;
	}

	public function getApi() : ?AdvancedJobsAPI{
		return $this->api;
	}

	protected function onEnable() : void{
		foreach(["jobs.yml", "config.yml", "languages/en_US.yml", "languages/uk_UA.yml"] as $file){
			$this->saveResource($file);
		}

		$this->settings = new Config($this->getDataFolder() . "config.yml", Config::YAML);
		$this->translator = new PrefixedTranslator(PluginTranslator::fromDirectory(
			$this,
			$this->getDataFolder() . "languages",
			defaultLocale: (string) $this->settings->get("language", "en_US")
		));

		$this->payroll = new Payroll(EconomyFactory::create(
			$this->getServer()->getPluginManager(),
			(string) $this->settings->get("economy", "auto"),
			(string) $this->settings->get("economyproviderapi-backend", "xp")
		));

		$storageConfig = $this->settings->get("storage", []);
		$store = new SwappableProgressStore(
			ProgressStoreFactory::create($this, $storageConfig),
			ProgressStoreFactory::normalizeType($storageConfig)
		);
		$this->store = $store;
		$migrator = new ProgressMigrator($this, $store, $this->settings);

		$pluginManager = $this->getServer()->getPluginManager();
		$pluginManager->registerEvent(PlayerLoginEvent::class, function(PlayerLoginEvent $e) : void{
			$this->store->load($e->getPlayer()->getName());
		}, EventPriority::MONITOR, $this);
		$pluginManager->registerEvent(PlayerQuitEvent::class, function(PlayerQuitEvent $e) : void{
			$this->store->unload($e->getPlayer()->getName());
		}, EventPriority::MONITOR, $this);

		$this->jobs = new JobRegistry($this->translator);
		$this->service = new JobService($this->jobs, $this->store, $this->payroll, $this->translator, $this->settings);
		$this->eventListener = new EventListener($this, $this->service);
		$this->jobs->load(
			(new Config($this->getDataFolder() . "jobs.yml", Config::YAML))->getAll(),
			$this->eventListener->register(...),
			$this->getLogger()
		);

		$this->api = new AdvancedJobsAPI($this->jobs, $this->service, $this->store);
		self::$instance = $this;

		$scoreHud = $pluginManager->getPlugin("ScoreHud");
		if($scoreHud !== null && $scoreHud->isEnabled() && $scoreHud instanceof ScoreHud){
			$this->scoreHud = new ScoreHudListener($this, $this->jobs, $this->store, $this->translator);
			$pluginManager->registerEvents($this->scoreHud, $this);
		}

		$this->forms = new JobForms($this->jobs, $this->service, $this->store, $this->translator, (bool) $this->settings->get("confirm-quit", true), MenuIcons::fromConfig($this->settings->get("button-icons")), (int) $this->settings->get("max-jobs", 0), (bool) $this->settings->get("direct-active-job-form", true));
		$interfaceMode = strtolower((string) $this->settings->get("interface-mode", JobCommand::MODE_BOTH));
		$this->command = new JobCommand($this, $this->forms, $this->jobs, $this->service, $this->store, $this->translator, $migrator, $interfaceMode);
		$this->getServer()->getCommandMap()->register($this->getName(), $this->command);

		$this->getScheduler()->scheduleRepeatingTask(new ClosureTask(fn() => $this->store->save()), 20 * 60);
	}

	/** @return array{jobs: int, locales: int} */
	public function reload() : array{
		$newConfig = new Config($this->getDataFolder() . "config.yml", Config::YAML);
		$interfaceMode = strtolower((string) $newConfig->get("interface-mode", JobCommand::MODE_BOTH));
		if(!in_array($interfaceMode, JobCommand::MODES, true)){
			throw new \RuntimeException("Unknown interface-mode '$interfaceMode', use " . implode(", ", JobCommand::MODES));
		}
		$economy = EconomyFactory::create(
			$this->getServer()->getPluginManager(),
			(string) $newConfig->get("economy", "auto"),
			(string) $newConfig->get("economyproviderapi-backend", "xp")
		);
		$translator = new PrefixedTranslator(PluginTranslator::fromDirectory(
			$this,
			$this->getDataFolder() . "languages",
			defaultLocale: (string) $newConfig->get("language", "en_US")
		));
		$jobsConfig = (new Config($this->getDataFolder() . "jobs.yml", Config::YAML))->getAll();

		$this->settings->reload();
		$this->translator = $translator;
		$this->payroll->setProvider($economy);
		$this->jobs->setTranslator($translator);
		$this->jobs->load($jobsConfig, $this->eventListener->register(...), $this->getLogger());
		$this->service->setTranslator($translator);
		$this->forms->reload(
			$translator,
			(bool) $this->settings->get("confirm-quit", true),
			MenuIcons::fromConfig($this->settings->get("button-icons")),
			(int) $this->settings->get("max-jobs", 0),
			(bool) $this->settings->get("direct-active-job-form", true)
		);
		$this->command->setTranslator($translator);
		$this->command->setMode($interfaceMode);
		$this->scoreHud?->reload($translator);

		return [
			"jobs" => count($this->jobs->getAll()),
			"locales" => count($translator->getLocales())
		];
	}

	protected function onDisable() : void{
		self::$instance = null;
		$this->api = null;
		$this->scoreHud = null;
		if(isset($this->store)){
			$this->store->close();
		}
	}
}
