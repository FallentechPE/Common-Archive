<?php

namespace Common\tasks;

use Common\Main;
use pocketmine\scheduler\Task;
use pmmp\thread\ThreadSafeArray;

class PingTask extends Task {

	private Main $plugin;

	public function __construct(Main $plugin) {
		$this->plugin = $plugin;
	}

	public function onRun(): void
	{
//	    TODO Thread Safe Issue!
//		$this->plugin->getServer()->getAsyncPool()->submitTask(new QueryNetwork(RedisConnector::getInstance()->getConfigData()));
	}
}