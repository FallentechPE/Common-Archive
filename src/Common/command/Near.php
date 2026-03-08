<?php


namespace Common\command;


use Common\Main;
use pocketmine\command\CommandSender;
use pocketmine\math\AxisAlignedBB;
use pocketmine\player\GameMode;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;

class Near extends BaseCommand
{

    /** @var int */
    public const RADIUS = 75;

    /**
     * Near constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "near", "See players around you");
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
        if (!$this->pl->staffapi->isSoftStaff($sender->getName())) {
            if (!$sender->hasPermission('core.near') and !$sender->hasPermission("essentials.near")) {
                $this->sendMessage($sender, "§4[Error]§c No permission!");
                return;
            }
        }
        $player = strtolower($sender->getName());
        $who = $player === strtolower($sender->getName()) ? "you" : $player;
        $players = [];
        $radius = self::RADIUS;
        foreach ($sender->getWorld()->getNearbyEntities(new AxisAlignedBB($sender->getPosition()->getFloorX() - $radius, $sender->getPosition()->getFloorY() - $radius, $sender->getPosition()->getFloorZ() - $radius, $sender->getPosition()->getFloorX() + $radius, $sender->getPosition()->getFloorY() + $radius, $sender->getPosition()->getFloorZ() + $radius), $sender) as $e) {
            if ($e instanceof Player && $e->getGamemode() !== GameMode::SPECTATOR()) {
                $players[$e->getName()] = (int)$e->getPosition()->distance($sender->getPosition());
            }
        }
        $count = count($players);
        if ($count < 1) {
            $m = TextFormat::GRAY . "There are no players near " . $who . TextFormat::GRAY . "! **";
        } else {
            $m = TextFormat::YELLOW . "There " . ($count > 1 ? "are " : "is ") . TextFormat::AQUA . $count . TextFormat::YELLOW . " player" . ($count > 1 ? "s " : " ") . "near " . $who . TextFormat::YELLOW . ":" . "\n";
            asort($players);
            foreach ($players as $name => $dist) {
                $m .= TextFormat::GREEN . $name . "§7[§f" . $dist . " blocks§7]§f, ";
            }
            $m = substr($m, 0, -2);
        }
        $m .= "\n§7Radius searched = $radius blocks";
        $this->sendMessage($sender, $m);
    }

}