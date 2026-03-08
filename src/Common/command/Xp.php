<?php


namespace Common\command;


use Common\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\utils\Limits;

class Xp extends BaseCommand
{

    /**
     * Xp constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "xp", "Give xp");
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if ($sender instanceof Player) {
            if (!$this->plugin->isTrusted($sender->getName())) {
                $this->sendMessage($sender, "§4[Error]§c No permission!");
                return;
            }
        }
        if (!isset($args[0]) or !isset($args[1]) or isset($args[2])) {
            $this->sendMessage($sender, "§c> Usage: /xp <player> <xp>");
            return;
        }
        $xp = $args[1];
        if (!is_int((int) $xp)) {
            $this->sendMessage($sender, "§4[Error]§c> XP specified not valid!");
            return;
        }
		$xp = (int) $xp;
        $playerName = strtolower($args[0]);
        $player = $this->pl->getServer()->getPlayerByPrefix($playerName);
        if (!$player instanceof Player) {
            if (file_exists($this->pl->getServer()->getDataPath() . "players/" . $playerName . ".dat")) {
                $namedtag = $this->pl->getServer()->getOfflinePlayerData($playerName);
                $namedtag->setInt("XpTotal", $xp);
                $this->pl->getServer()->saveOfflinePlayerData($playerName, $namedtag);
                $this->sendMessage($sender, "§6Changed $playerName's §6XP to §a$xp!");
            } else {
                $this->sendMessage($sender, "§4[Error]§c User file not found!");
            }
            return;
        }
        $name = strtolower($player->getName());
        $totalXp = $player->getXpManager()->getCurrentTotalXp() + $xp;
        if ($totalXp > Limits::INT32_MAX or $totalXp < 0) {
            $this->sendMessage($sender, "§4[Error]§c> XP going out of bounds. Cannot go below 0 and cannot go above " . number_format(Limits::INT32_MAX));
            return;
        }
        if ($xp < 0) {
            if ($player->getXpManager()->getCurrentTotalXp() < -$xp) {
                $this->sendMessage($sender, "§4[Error]§c> Player does not have §a$xp XP §cto remove!");
                return;
            }
            $this->sendMessage($player, "§cRemoved §a$xp §cXP! Do /myxp");
            $this->sendMessage($sender, "§cRemoved §a$xp §cXP from §e$name!");
        } else {
            $this->sendMessage($player, "§6Added §a$xp §6XP! Do /myxp");
            $this->sendMessage($sender, "§6Gave §a$xp §6XP to §e$name!");
        }
        $player->getXpManager()->addXp($xp);
    }

}