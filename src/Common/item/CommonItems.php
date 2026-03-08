<?php

namespace Common\item;

use customiesdevs\customies\item\CustomiesItemFactory;
use pocketmine\item\Item;
use pocketmine\item\StringToItemParser;
use pocketmine\utils\CloningRegistryTrait;

/**
 * This doc-block is generated automatically, do not modify it manually.
 * This must be regenerated whenever registry members are added, removed or changed.
 * @see build/generate-registry-annotations.php
 * @generate-registry-docblock
 *
 *
 * @method static \pocketmine\item\Item VAULTED_BOOK()
 * @method static \pocketmine\item\Item COMMON_BOOK()
 * @method static \pocketmine\item\Item RARE_BOOK()
 * @method static \pocketmine\item\Item LEGENDARY_BOOK()
 * @method static \pocketmine\item\Item EXCLUSIVE_BOOK()
 * @method static \pocketmine\item\Item ANCIENT_BOOK()
 *
 *
 * @method static \pocketmine\item\Item VOTE_KEY()
 * @method static \pocketmine\item\Item COMMON_KEY()
 * @method static \pocketmine\item\Item RARE_KEY()
 * @method static \pocketmine\item\Item LEGENDARY_KEY()
 * @method static \pocketmine\item\Item MYSTIC_KEY()
 */
final class CommonItems {
	use CloningRegistryTrait;

	protected static function register(string $name, Item $item) : void{
		self::_registryRegister($name, $item);
	}

    private static function registerCustomItem(string $id, string $class, ?string $name = null, ?string $exceptionId = null):void {
        $identifier = "skyblock:" . $id;
        CustomiesItemFactory::getInstance()->registerItem($class, $identifier, $name ?? $id);
        $item = CustomiesItemFactory::getInstance()->get($identifier);
        StringToItemParser::getInstance()->register($exceptionId ?? $id, fn() => clone $item);
        self::_registryRegister($exceptionId ?? $id, $item);
    }

	/**
	 * @return Item[]
	 * @phpstan-return array<string, Item>
	 */
	public static function getAll() : array{
		//phpstan doesn't support generic traits yet :(
		/** @var Item[] $result */
		$result = self::_registryGetAll();
		return $result;
	}
	protected static function setup() : void{
//		self::register("elytra", new Elytra(new ItemIdentifier(ItemTypeIds::newId()), "Elytra"));
//		self::register("firework", new Fireworks(new ItemIdentifier(ItemTypeIds::newId()), "Firework"));
//        self::register("ender_eye", new EyeOfEnder(new ItemIdentifier((ItemTypeIds::newId())),"Eye of Ender"));
//        self::register("skull", new Item(new ItemIdentifier(ItemTypeIds::newId()),"Player Head"));
//        self::register("name_tag", new Item(new ItemIdentifier(ItemTypeIds::newId()), "Name Tag"));
//        self::register("carrot_on_a_stick", new Item(new ItemIdentifier(ItemTypeIds::newId()), "Carrot on a Stick"));
//
//        self::registerCustomItem("vaulted_book", VaultedBook::class);
//        self::registerCustomItem("common_book", CommonBook::class);
//        self::registerCustomItem("rare_book", RareBook::class);
//        self::registerCustomItem("legendary_book", LegendaryBook::class);
//        self::registerCustomItem("exclusive_book", ExclusiveBook::class);
//        self::registerCustomItem("ancient_book", AncientBook::class);
//
//        self::registerCustomItem("vote_key", VoteKey::class);
//        self::registerCustomItem("common_key", CommonKey::class);
//        self::registerCustomItem("rare_key", RareKey::class);
//        self::registerCustomItem("legendary_key", LegendaryKey::class);
//        self::registerCustomItem("mystic_key", MysticKey::class);
//        self::registerCustomItem("diamond_scythe",EnchantedBook::class, "§sScythe");
	}




//    static function isBook($typeId){
//        if ($typeId === ItemTypeIds::ENCHANTED_BOOK or
//            $typeId === CommonItems::COMMON_BOOK()->getTypeId() or
//            $typeId === CommonItems::RARE_BOOK()->getTypeId() or
//            $typeId === CommonItems::LEGENDARY_BOOK()->getTypeId() or
//            $typeId === CommonItems::EXCLUSIVE_BOOK()->getTypeId() or
//            $typeId === CommonItems::ANCIENT_BOOK()->getTypeId() or
//            $typeId === CommonItems::VAULTED_BOOK()->getTypeId()
//        ){
//            return true;
//        }
//        return false;
//    }

}