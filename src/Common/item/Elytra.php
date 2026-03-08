<?php

declare(strict_types=1);

namespace Common\item;

use pocketmine\item\Durable;

class Elytra extends Durable
{

    /**
     * @return int
     */
    public function getMaxStackSize(): int
    {
        return 1;
    }

    /**
     * @return int
     */
    public function getMaxDurability(): int
    {
        return 250;
    }

}