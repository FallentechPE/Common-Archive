<?php


namespace Common\command;


use Common\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class Peace extends BaseCommand
{

    /**
     * Peace constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "peace", "Go in peace mode");
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (!$sender instanceof Player) {
            $this->sendMessage($sender, "§4[Error]§c Run command in game!");
            return;
        }
        if ($this->pl->server === "UHC") {
            $this->sendMessage($sender, "§4[Error] §cCommand is disabled here!");
            return;
        }
        if (isset($args[0])) {
            $this->sendMessage($sender, "§cUsage: /peace");
            return;
        }
        if ($sender->getWorld()->getDisplayName() === "PvP") {
            $this->sendMessage($sender, "§4[Error]§c Cannot use the command here!");
            return;
        }
        if (isset($this->pl->peace[$sender->getName()])) {
            foreach ($this->pl->getServer()->getOnlinePlayers() as $players) {
                $sender->showPlayer($players);
            }
            $this->sendMessage($sender, "§cYou are not in peace mode anymore");
            unset($this->pl->peace[$sender->getName()]);
        } else {
            foreach ($this->pl->getServer()->getOnlinePlayers() as $players) {
                $sender->hidePlayer($players);
            }
            $this->sendMessage($sender, "§aYou are now playing in peace mode.\n§eNo one can see what you type and you cant see any player, and you wont get any player chat, you are only able to see server messages!");
            $this->pl->peace[$sender->getName()] = $sender->getName();
        }
    }

}