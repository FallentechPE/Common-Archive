<?php

namespace Common;

use Common\block\BFactory;
use Common\command\CommandFactory;
use Common\db\Connector;
use Common\entity\EFactory;
use Common\item\IFactory;
use Common\tasks\PingTask;
use Gandalf\Main as Gandalf;
use JsonException;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\plugin\Plugin;
use pocketmine\plugin\PluginBase;
use pocketmine\utils\Config;
use pocketmine\utils\Limits;
use pocketmine\utils\TextFormat;
use pocketmine\world\World;
use poggit\libasynql\DataConnector;
use Staff\StaffAPI;

class Main extends PluginBase
{

    /** @var Main */
    private static Main $object;

    /** @var string */
    public string $server = "", $sbtype = "";

    /** @var array */
    public array $blocks = [], $payxp = [], $using = [];

    /** @var string[] */
    public array $sclist = ['xb', 'clt', 'pref', 'home', 'cs', 'chair', 'rtime', 'scxp', 'sc', 'cc', 'fly', 'ic', 'enchant', 'effect', 'hud', 'time', 'celist', 'combiner', 'ench', 'upgrade', 'merger', 'manashop', 'spawner', 'enchanter', 'carver', 'inferno', 'levelup', 'vulcan', 'removece', 'removeve', 'maxer', 'seemana', 'seexp', 'seemoney', 'lastseen', 'servers', 'fixer', 'claimallkits', 'spawn', 'shop', 'kit', 'is', 'sh', 'disposal', 'myxp', 'shxp', 'trash', 'sa', 'saxp', 'condense', 'fix', 'fixall', 'heal', 'feed', 'condenseall', 'warp', 'cleareffects'];

    /** @var array */
    public array $eletimer = [], $disposal, $signtimer = [];
	/** @var array */
	public array $peace = [], $seepms = [], $bcUPdate = [];

    /** @var Config */
    public Config $config, $dbconfig;

    /** @var Connector */
    private Connector $conn;

    /** @var array */
    public array $wcfg = [], $vpconfirm = [], $pgupdate = [], $pres_claim_confirm = [];

    public StaffAPI|null $staffapi = null;

    public ?Gandalf $gandalf = null;

    /** @var bool */
    public bool $loaded = false;

    /** @var string */
    public const PREFIX = TextFormat::GREEN . TextFormat::BOLD . "[" . TextFormat::AQUA . "FT" . TextFormat::GREEN . "]> " . TextFormat::RESET . TextFormat::GOLD;

	public int $totalplayers = 0;
	public int $maxplayers = 100;
	public array $stats = [];

    /**
     * @return Main
     */
    public static function getInstance(): Main
    {
        return self::$object;
    }

    /**
     * @param string $name
     * @return bool
     */
    public function isTrusted(string $name): bool
    {
        return in_array(strtolower($name), ["infern101", "console", "rcon", "dr derpwhiskers", "joshy3282", "c4lmpro"]);
    }

    public function onEnable(): void
    {
        $this->loadWPConfig();
        $this->setPlugins();
        $this->setClasses();
        $this->setEventListener();
        $this->loaded = true;
		$this->getScheduler()->scheduleRepeatingTask(new PingTask($this), 20 * 15);
		$this->getLogger()->info(TextFormat::GREEN . "Common has been Enabled!");
        //if($this->config->get("remove-log"))	unlink(\pocketmine\DATA . "server.log") or $this->getLogger()->error("Failed to delete server log");
    }

    public function onLoad(): void
    {
        $this->loadConfig();
        $this->server = str_replace('-Core', '', $this->config->get("core-name"));
        if ($this->config->exists("type")) $this->sbtype = $this->config->get("type");
        self::$object = $this;
    }

    /**
     * @return string
     */
    public function getServerName(): string
    {
        return $this->server;
    }

    public function setClasses(): void
    {
        new EFactory($this);
        new BFactory($this);
        new IFactory($this);
        $this->conn = new Connector($this);
        new CommandFactory($this);
    }

    public function getConnector(): DataConnector
    {
        return $this->conn->getConnector();
    }

    public function setPlugins(): void
    {
        $this->gandalf = $this->getServer()->getPluginManager()->getPlugin("Gandalf");
        $this->staffapi = $this->getServer()->getPluginManager()->getPlugin("APIStaff")->getApi();
    }

    public function loadWPConfig(): void
    {
        foreach ($this->getServer()->getWorldManager()->getWorlds() as $lv) {
            if (!$lv instanceof World) continue;
            $world = $lv->getDisplayName();
            if (isset($this->wcfg[$world])) continue; // world is already loaded!
            if (!$this->getServer()->getWorldManager()->isWorldGenerated($world)) continue;
            if (!$this->getServer()->getWorldManager()->isWorldLoaded($world)) {
                $path = $this->getServer()->getDataPath() . "worlds/" . $world . "/";
            } else {
                $level = $this->getServer()->getWorldManager()->getWorldByName($world);
                if (!$level) continue;
                $path = $level->getProvider()->getPath();
            }
            $path .= "wpcfg.yml";
            if (is_file($path)) {
                $this->wcfg[$world] = (new Config($path, Config::YAML, []))->getAll();
            }
        }
    }

    public function loadConfig(): void
    {
        $this->saveDefaultConfig();
        $this->config = new Config($this->getDataFolder() . "config.yml", Config::YAML);

        $this->saveResource("database.yml");
        $this->dbconfig = new Config($this->getDataFolder() . "database.yml", Config::YAML);

        $this->loadBlocks();
    }

    public function loadBlocks(): void
    {
        if (file_exists($this->getDataFolder() . "blocks.sl")) {
            $this->blocks = unserialize(file_get_contents($this->getDataFolder() . "blocks.sl"));
        }
    }

    public function saveConfig(): void
    {
        $this->unloadWPConfig();
        $this->saveBlocks();
    }

    /**
     * @return Plugin|null
     */
    public function getMainCore(): ?Plugin
    {
        return $this->getServer()->getPluginManager()->getPlugin($this->config->get("core-name"));
    }

    public function onDisable(): void
    {
        if ($this->loaded) {
            $this->saveConfig();
        }
        $this->conn->closeConnection();
        $this->getLogger()->info(TextFormat::RED . "Common has been Disabled");
    }

    public function unloadWPConfig(): void
    {
        foreach ($this->getServer()->getWorldManager()->getWorlds() as $lv) {
            if (!$lv instanceof World) continue;
            $world = $lv->getDisplayName();
            if (!isset($this->wcfg[$world])) continue;
            if (!$this->getServer()->getWorldManager()->isWorldLoaded($world)) {
                $path = $this->getServer()->getDataPath() . "worlds/" . $world . "/";
            } else {
                $level = $this->getServer()->getWorldManager()->getWorldByName($world);
                if (!$level) return;
                $path = $level->getProvider()->getPath();
            }
            $path .= "wpcfg.yml";
            if (count($this->wcfg[$world])) {
                $yaml = new Config($path, Config::YAML, []);
                $yaml->setAll($this->wcfg[$world]);
                try {
                    $yaml->save();
                } catch (JsonException) {
                }
            } else {
                unlink($path);
            }
            unset($this->wcfg[$world]);
        }
    }

    public function saveBlocks(): void
    {
        file_put_contents($this->getDataFolder() . "blocks.sl", serialize($this->blocks));
    }

    public function setEventListener(): void
    {
        new EventListener($this);
    }

    /**
     * @param CommandSender $sender
     * @param String $message
     */
    public function sendMessage(CommandSender $sender, string $message): void
    {
        $sender->sendMessage(self::PREFIX . $message);
    }

    /**
     * @param Player $player
     * @param int $xp
     * @return void
     */
    public static function safeXPAdd(Player $player, int $xp): void
    {
        if (($player->getXpManager()->getCurrentTotalXp() + $xp) > Limits::INT32_MAX) {
            Main::getInstance()->sendMessage($player, "§cYour XP total is exceeding the limit - " . number_format(Limits::INT32_MAX) . "! Please add some XP to your xpbank using /xb add");
        } else {
            $player->getXpManager()->addXp($xp, false);
        }
    }

    /**
     * @param array $result
     * @return void
     */
    public function postQuery(array $result): void
    {
        $this->totalplayers = $result[0];
        $this->maxplayers = $result[1];
        $this->stats = $result[2];
    }

}
