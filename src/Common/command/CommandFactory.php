<?php


namespace Common\command;


use Common\Main;

final class CommandFactory
{

    /** @var string[] */
    const COMMANDS = [
        Prestige::class,
        Extinguish::class,
        Dispose::class,
        ScList::class,
        WP::class,
        Peace::class,
        Block::class,
        Unblock::class,
        Blocklist::class,
        Near::class,
        SeePms::class,
        Condense::class,
        CondenseAll::class,
        SeeXp::class,
        Xp::class,
        PayXp::class,
        VotePoints::class,
        Test::class,
    ];

    /** @var Main $plugin */
    private Main $plugin;

    /**
     * CommandFactory constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        $this->plugin = $plugin;
        $this->init();
    }

    public function init(): void
    {
        $commands = [];
        foreach (self::COMMANDS as $commandClass) {
            $commands[] = new $commandClass($this->plugin);
        }
        $this->plugin->getServer()->getCommandMap()->registerAll('Common', $commands);
    }

}