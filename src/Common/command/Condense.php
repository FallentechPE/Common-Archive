<?php


namespace Common\command;


use Common\Main;
use pocketmine\block\VanillaBlocks;
use pocketmine\command\CommandSender;
use pocketmine\item\StringToItemParser;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat as TF;

class Condense extends BaseCommand
{

    /**
     * Condense constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "condense", "Condense held items into blocks");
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
        if (isset($args[0])) {
            $this->sendMessage($sender, TF::GOLD . "Usage: /$commandLabel");
            return;
        }
		$condenseShapes = [VanillaItems::COAL()->getVanillaName() => VanillaBlocks::COAL()->asItem()->getVanillaName(),
			VanillaItems::IRON_INGOT()->getVanillaName() => VanillaBlocks::IRON()->asItem()->getVanillaName(),
			VanillaItems::GOLD_INGOT()->getVanillaName() => VanillaBlocks::GOLD()->asItem()->getVanillaName(),
			VanillaItems::DIAMOND()->getVanillaName() => VanillaBlocks::DIAMOND()->asItem()->getVanillaName(),
			VanillaItems::EMERALD()->getVanillaName() => VanillaBlocks::EMERALD()->asItem()->getVanillaName(),
			VanillaItems::LAPIS_LAZULI()->getVanillaName() => VanillaBlocks::LAPIS_LAZULI()->asItem()->getVanillaName(),
			VanillaItems::NETHER_QUARTZ()->getVanillaName() => VanillaBlocks::QUARTZ()->asItem()->getVanillaName()];        $item = $sender->getInventory()->getItemInHand();
        $this->sendMessage($sender, "§eCondensing Items...");
		$str = $item->getVanillaName();
        if (!isset($condenseShapes[$str])) {
            $this->sendMessage($sender, "§4[Error] §cThat item cannot be condensed!");
            return;
        }
        if ($item->getVanillaName() === VanillaItems::NETHER_QUARTZ()->getVanillaName()) $shape = 4;
        else $shape = 9;
        $newName = $condenseShapes[$str];
        $count = floor($item->getCount() / $shape);
        if ($count < 1) {
            $this->sendMessage($sender, "§4[Error] §cYou are not holding enough items to make a block!");
            return;
        }
		$newItems = StringToItemParser::getInstance()->parse($newName)->setCount($count);
        if (!$sender->getInventory()->canAddItem($newItems)) {
            $this->sendMessage($sender, "§4[Error] §cNo space in inventory!");
            return;
        }
        $item->setCount($item->getCount() - ($count * $shape));
        $sender->getInventory()->setItemInHand($item);
        $sender->getInventory()->addItem($newItems);
        $this->sendMessage($sender, "§eItems condensed.");
    }

}