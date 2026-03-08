<?php


namespace Common\command;


use Common\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\utils\Limits;

class PayXp extends BaseCommand
{

    /**
     * PayXp constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "payxp", "Pay your xp", "", ["givexp"]);
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (!$sender instanceof Player) {
            $this->sendMessage($sender, "§4[Error]§c Run this command in game!");
            return;
        }
        if (!isset($args[0]) or !isset($args[1])) {
            $this->sendMessage($sender, "§cUsage: /givexp <player> <XP>");
            return;
        }
        $playerName = strtolower($args[0]);
        $player = $this->pl->getServer()->getPlayerByPrefix($playerName);
        if (!$player instanceof Player) {
            $this->sendMessage($sender, "§4That player isnt online!");
            return;
        }
        if (strtolower($sender->getName()) === strtolower($player->getName())) {
            $this->sendMessage($sender, "§4[Error]§c You can't pay yourself!");
            return;
        }
        if (!is_int((int) $args[1])) {
            $this->sendMessage($sender, "§4[Error]§c Enter a valid XP number!");
            return;
        }
        $xp = (int)$args[1];
        $min = 500;
        if ($xp <= $min) {
            $this->sendMessage($sender, "§4[Error]§c Enter XP greater than $min!");
            return;
        }
        $max = 15;
        if (isset($this->pl->payxp[$sender->getName()])) {
            if (($left = $this->pl->payxp[$sender->getName()] - time()) > 0) {
                $this->sendMessage($sender, "§4[Error]§c Please wait §7$left §csecs to use this command again!");
                return;
            }
        }
        $sxp = $sender->getXpManager()->getCurrentTotalXp();
        if ($sxp < $xp) {
            $this->sendMessage($sender, "§4[Error]§c You don't have §6{$xp} §cXP to give to that player!");
            return;
        }
        if (($player->getXpManager()->getCurrentTotalXp() + $xp) > Limits::INT32_MAX) {
            $this->sendMessage($sender, "§4[Error]§c Cannot pay " . number_format($xp) . " XP to that player. It goes above the XP limit - " . number_format(Limits::INT32_MAX));
            return;
        }
        $sender->getXpManager()->subtractXp($xp);
        $player->getXpManager()->addXp($xp);
        $this->pl->payxp[$sender->getName()] = time() + $max;
        $this->sendMessage($sender, "§eGave §6{$xp}§eXP to §a{$player->getName()}'s §esuccessfully! Your XP: §6{$sender->getXpManager()->getCurrentTotalXp()}§eXP");
        $this->sendMessage($player, "§eReceived §6{$xp}§eXP from §a{$sender->getName()}§e's successfully! Your XP: §6{$player->getXpManager()->getCurrentTotalXp()}§eXP");
    }

}