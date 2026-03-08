<?php

namespace Common\block;

use pocketmine\block\Block;
use pocketmine\block\BlockBreakInfo;
use pocketmine\block\BlockIdentifier;
use pocketmine\block\BlockToolType;
use pocketmine\block\BlockTypeIds;
use pocketmine\block\BlockTypeInfo;
use pocketmine\utils\CloningRegistryTrait;

/**
 * This doc-block is generated automatically, do not modify it manually.
 * This must be regenerated whenever registry members are added, removed or changed.
 * @see build/generate-registry-annotations.php
 * @generate-registry-docblock
 *
 * @method static \pocketmine\block\Opaque DRAGON_EGG()
 * @method static \pocketmine\block\Opaque JUKEBOX()
 */
final class CommonBlocks{
	use CloningRegistryTrait;
	private function __construct(){
		//NOOP
	}
	protected static function register(string $name, Block $block) : void{
		self::_registryRegister($name, $block);
	}
	/**
	 * @return Block[]
	 * @phpstan-return array<string, Block>
	 */
	public static function getAll() : array{
		//phpstan doesn't support generic traits yet :(
		/** @var Block[] $result */
		$result = self::_registryGetAll();
		return $result;
	}
	protected static function setup() : void{
		//If you want, store this ID somewhere for later, but you can always get it by doing ExtraVanillaBlocks::TARGET()->getTypeId()
		self::register("ender_dragon_spawn_egg", new DragonEgg(new BlockIdentifier(BlockTypeIds::DRAGON_EGG), "Dragon Egg", new BlockTypeInfo(new BlockBreakInfo(3.0, BlockToolType::NONE, 0, 45.0))));
		self::register("jukebox", new Jukebox(new BlockIdentifier(BlockTypeIds::JUKEBOX), "Jukebox", new BlockTypeInfo(new BlockBreakInfo(2.0, BlockToolType::NONE, 0, 6.0))));
	}
}