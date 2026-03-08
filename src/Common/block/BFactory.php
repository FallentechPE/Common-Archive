<?php


namespace Common\block;


use Common\Main;
use pocketmine\block\Block;
use pocketmine\block\RuntimeBlockStateRegistry;
use pocketmine\item\StringToItemParser;
use pocketmine\world\format\io\GlobalBlockStateHandlers;

final class BFactory
{

    /** @var Main $pl */
    public Main $pl;

    /**
     * BFactory constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        $this->pl = $plugin;
        $this->init();
    }

    private function init(): void
    {
//		self::registerSimpleBlock(BlockTypeNames::DRAGON_EGG, CommonBlocks::DRAGON_EGG(), ["dragon_egg"]);
//		self::registerSimpleBlock(BlockTypeNames::JUKEBOX, CommonBlocks::JUKEBOX(), ["jukebox"]);
        $this->pl->getServer()->getLogger()->info("§f=> §eRegistered §eblocks! §f<=");
    }

	private static function registerSimpleBlock(string $id, Block $block, array $stringToItemParserNames) : void{
		RuntimeBlockStateRegistry::getInstance()->register($block);
		GlobalBlockStateHandlers::getDeserializer()->mapSimple($id, fn() => clone $block);
		GlobalBlockStateHandlers::getSerializer()->mapSimple($block, $id);
		foreach($stringToItemParserNames as $name){
			StringToItemParser::getInstance()->registerBlock($name, fn() => clone $block);
		}
	}
}