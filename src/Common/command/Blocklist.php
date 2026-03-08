<?php


namespace Common\command;


use Common\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;

class Blocklist extends BaseCommand
{

    /**
     * Blocklist constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "blocklist", "See your Block list");
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (!$sender instanceof Player) {
            $this->sendMessage($sender, "§cRun command in game.");
            return;
        }
        if (isset($args[1])) {
            $this->sendMessage($sender, "§c> Usage: /blocklist <page>");
            return;
        }
        if (!isset($this->pl->blocks[strtolower($sender->getName())])) {
            $this->sendMessage($sender, "§4[Error]§c You havent blocked anyone by /block yet!");
            return;
        }
        if (!isset($args[0])) $page = 1;
        else {
            if (!is_int((int) $args[0])) {
                $this->sendMessage($sender, "§4[Error]§e That page cannot be found.");
                return;
            } else    $page = (int) $args[0];
        }
        $this->sendBlockList($sender, $this->pl->blocks[strtolower($sender->getName())], $page);

    }

    /**
     * @param CommandSender $sender
     * @param array $blocks
     * @param int $page
     */
    public static function sendBlockList(CommandSender $sender, array $blocks, int $page): void
    {
        $total = count($blocks);
        $pages = ceil($total / 8);
        if ($pages < $page) {
            $sender->sendMessage("§4[Error]§e That page cannot be found.\nLast page = $pages");
            return;
        }
        $endnum = $page * 8;
        $startnum = $endnum - 7;
        $i = 1;
        $sender->sendMessage(TextFormat::DARK_GREEN . "-----------" . TextFormat::BOLD . TextFormat::AQUA . " [" . TextFormat::GREEN . "Block List" . TextFormat::AQUA . "] " . TextFormat::RESET . TextFormat::DARK_GREEN . "-----------");
        foreach ($blocks as $name => $data) {
            if ($i >= $startnum and $i <= $endnum)
                $sender->sendMessage(TextFormat::AQUA . "{$i} - §a{$name}");
            $i++;
        }
        $sender->sendMessage(TextFormat::DARK_GREEN . "-----------------" . TextFormat::BOLD . TextFormat::AQUA . " [" . TextFormat::GREEN . "$page/$pages" . TextFormat::AQUA . "] " . TextFormat::RESET . TextFormat::DARK_GREEN . "-----------------");
        $sender->sendMessage(TextFormat::YELLOW . "Do /unblock <player> to unblock a player!");
    }

}