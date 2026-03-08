<?php


namespace Common\command;


use Common\Main;
use pocketmine\command\CommandSender;
use pocketmine\entity\Human;

class SeeXp extends BaseCommand
{

    /**
     * SeeXp constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "seexp", "See a players xp");
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (!isset($args[0]) or isset($args[1])) {
            $this->sendMessage($sender, "§cUsage: /seexp <player>");
            return;
        }
        $playerName = strtolower($args[0]);
        $player = $this->pl->getServer()->getPlayerByPrefix($playerName);
        if ($player == null) {
            $this->sendMessage($sender, "§4[Error]§c That player is not online!");
            return;
        }
        if ($player instanceof Human) $this->sendMessage($sender, "§a{$player->getName()}§e's XP: §b{$player->getXpManager()->getCurrentTotalXp()}");
        else $this->sendMessage($sender, "§4[Error]§c Invalid request!");
    }

}