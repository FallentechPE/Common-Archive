<?php

namespace Common\db;

use Common\Main;
use poggit\libasynql\DataConnector;
use poggit\libasynql\libasynql;

class Connector
{

    /** @var Main */
    private Main $plugin;

    /** @var DataConnector */
    private DataConnector $conn;

    /**
     * Connector constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        $this->plugin = $plugin;
        $this->init();
    }

    private function init(): void
    {
        $this->conn = $connector = libasynql::create($this->plugin, $this->plugin->dbconfig->get('database'), ['mysql' => 'mysql.sql']);

        $connector->executeGeneric("vp.init");
        $connector->executeGeneric("prestige.init");
        $connector->executeGeneric("vplog.init");
        $connector->waitAll();
    }

    public function closeConnection(): void
    {
        if ($this->conn !== null && isset($this->conn)) {
            $this->conn->waitAll();
            $this->conn->close();
        }
    }

    /**
     * @return DataConnector
     */
    public function getConnector(): DataConnector
    {
        return $this->conn;
    }

}