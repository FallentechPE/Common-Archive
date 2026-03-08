<?php

namespace Common\tasks;

use Common\Main;

use Exception;
use pocketmine\scheduler\AsyncTask;
use RedisClient\ClientFactory;
use pmmp\thread\ThreadSafeArray;

class QueryNetwork extends AsyncTask {

	/**
	 * @var array
	 */
	private array $servers = ["red", "facs", "mg"];
	/**
	 * @var array
	 */
	private mixed $configData;

	/**
	 * NetworkSyncTask constructor.
	 * @param array $configData
	 */
	public function __construct(array $configData) {
		$this->configData = ThreadSafeArray::fromArray($configData);
	}

	public function onRun(): void {
		$redis = ClientFactory::create([
			"server" => $this->configData["server"],
			"timeout" => $this->configData["timeout"],
			"password" => $this->configData["password"]
		]);

		$stats = [];
		$total = 0;
		$max = 0;

		foreach ($this->servers as $server) {
			try {
				$query = $redis->executeRaw(["GET", "servers." . $server]);
				$result = (array) json_decode($query, true);
			} catch (Exception) {
				$stats[$server] = [];
				continue;
			}

			if (empty($result) || !isset($result["online"])) continue;

			$total += $result["player_count"];
			$max += $result["max_players"];
			$stats[$server] = $result;
		}

		$this->setResult([$total, $max, $stats]);
	}

	public function onCompletion(): void
	{
		Main::getInstance()->postQuery($this->getResult());
	}

}