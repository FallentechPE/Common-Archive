<?php

namespace Common\item;

use Common\Main;
use pocketmine\data\bedrock\item\SavedItemData;
use pocketmine\item\Item;
use pocketmine\item\LegacyStringToItemParser;
use pocketmine\item\StringToItemParser;
use pocketmine\world\format\io\GlobalItemDataHandlers;

final class IFactory
{

    /** @var Main */
    private Main $pl;

    /**
     * IFactory constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        $this->pl = $plugin;
//        $this->init();
    }

    private function init(): void
    {
        $this->pl->getServer()->getLogger()->info("§f=> §eRegistered §eitems! §f<=");


        /**Simply added so that legacy kits still work that use these ids*/
        LegacyStringToItemParser::getInstance()->addMapping("1001","skyblock:vote_key");
        LegacyStringToItemParser::getInstance()->addMapping("1002","skyblock:common_key");
        LegacyStringToItemParser::getInstance()->addMapping("1003","skyblock:rare_key");
        LegacyStringToItemParser::getInstance()->addMapping("1004","skyblock:legendary_key");
        LegacyStringToItemParser::getInstance()->addMapping("1005","skyblock:mystic_key");

        LegacyStringToItemParser::getInstance()->addMapping("1011","skyblock:vaulted_book");
        LegacyStringToItemParser::getInstance()->addMapping("1012","skyblock:common_book");
        LegacyStringToItemParser::getInstance()->addMapping("1013","skyblock:rare_book");
        LegacyStringToItemParser::getInstance()->addMapping("1014","skyblock:legendary_book");
        LegacyStringToItemParser::getInstance()->addMapping("1015","skyblock:exclusive_book");
        LegacyStringToItemParser::getInstance()->addMapping("1016","skyblock:ancient_book");

		LegacyStringToItemParser::getInstance()->addMapping("1017","skyblock:zinc_ingot");
		LegacyStringToItemParser::getInstance()->addMapping("1018","skyblock:topaz");

		LegacyStringToItemParser::getInstance()->addMapping("1020", "skyblock:mob_soul");

	}

	private static function registerSimpleItem(string $id, Item $item, array $stringToItemParserNames) : void{
		GlobalItemDataHandlers::getDeserializer()->map($id, fn() => clone $item);
		GlobalItemDataHandlers::getSerializer()->map($item, fn() => new SavedItemData($id));
		foreach($stringToItemParserNames as $name){
			StringToItemParser::getInstance()->register($name, fn() => clone $item);
		}
	}

}