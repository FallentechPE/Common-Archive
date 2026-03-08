<?php


namespace Common\command;


use Common\Main;
use pocketmine\block\VanillaBlocks;
use pocketmine\command\CommandSender;
use pocketmine\item\StringToItemParser;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat as TF;

class CondenseAll extends BaseCommand
{

    /**
     * CondenseAll constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "condenseall", "Condense whole inventory", "", ['ca']);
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
        if (!($sender->hasPermission("core.condenseall") or \SkyBlock\Main::getInstance()->isTrusted(strtolower($sender->getName())))) {
            $this->sendMessage($sender, "§4[Error] §cNo permission! Premium command");
            return;
        }
        if (isset($args[0])) {
            $this->sendMessage($sender, TF::GOLD . "Usage: /condenseall");
            return;
        }
        $condenseShapes = [
            VanillaItems::COAL()->getVanillaName() => VanillaBlocks::COAL()->asItem()->getVanillaName(),
			VanillaItems::IRON_INGOT()->getVanillaName() => VanillaBlocks::IRON()->asItem()->getVanillaName(),
			VanillaItems::GOLD_INGOT()->getVanillaName() => VanillaBlocks::GOLD()->asItem()->getVanillaName(),
			VanillaItems::DIAMOND()->getVanillaName() => VanillaBlocks::DIAMOND()->asItem()->getVanillaName(),
			VanillaItems::EMERALD()->getVanillaName() => VanillaBlocks::EMERALD()->asItem()->getVanillaName(),
			VanillaItems::LAPIS_LAZULI()->getVanillaName() => VanillaBlocks::LAPIS_LAZULI()->asItem()->getVanillaName(),
			VanillaItems::NETHER_QUARTZ()->getVanillaName() => VanillaBlocks::QUARTZ()->asItem()->getVanillaName()];
        $this->sendMessage($sender, "§eCondensing all Items in inventory...");
        $inv = $sender->getInventory();
        $totcount = [];
        foreach ($inv->getContents() as $item) {
            $str = $item->getVanillaName();
            if (!isset($condenseShapes[$str])) continue;
            if (!isset($totcount[$str])) $totcount[$str]["count"] = 0;
            $totcount[$str]["count"] += $item->getCount();
            $totcount[$str]["itemname"] = $item->getVanillaName();
        }
        foreach ($totcount as $itemname => $data) {
            $icount = $data["count"];
            if ($data["itemname"] === VanillaItems::NETHER_QUARTZ()->getVanillaName()) $shape = 4;
            else $shape = 9;
            $totbl = (int)floor($icount / $shape);
            $left = (int)$icount % $shape;
            if ($totbl < 1) continue;
            $newName = $condenseShapes[$itemname];
			$newItems = StringToItemParser::getInstance()->parse($newName)->setCount($totbl);
			$leftItems = StringToItemParser::getInstance()->parse($data["itemname"])->setCount($left);
			$temp = StringToItemParser::getInstance()->parse($data["itemname"])->setCount($icount);
            $inv->remove($temp);
            $canadd = true;
            if (!$inv->canAddItem($newItems)) $canadd = false;
            if (!$inv->canAddItem($leftItems)) $canadd = false;
            if (!$canadd) {
                $inv->addItem($temp);
            } else {
                $inv->addItem($newItems);
                $inv->addItem($leftItems);
            }
        }
        $this->sendMessage($sender, "§eItems condensed.");
    }

}