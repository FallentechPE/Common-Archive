<?php


namespace Common\tasks;


use Closure;
use pocketmine\scheduler\AsyncTask;

class BuycraftFix extends AsyncTask
{

    /** @var string */
    private string $username;

    /**
     * BuycraftFix constructor.
     * @param string $username
     * @param Closure $closure
     */
    public function __construct(string $username, Closure $closure)
    {
        $this->username = $username;
        $this->storeLocal("1", $closure);
    }

    public function onRun(): void
    {
        $url = "http://play.fallentech.io/playerdata/?key=&type=buycraftfix&username=" . urlencode($this->username);
        $resp = json_decode(file_get_contents($url), true);
        $this->setResult(["resp" => $resp]);
    }


    public function onCompletion(): void
    {
        if (($closure = $this->fetchLocal("1")) === null) return;
        $closure($this->getResult());
    }

}