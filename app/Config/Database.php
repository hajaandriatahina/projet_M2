<?php

namespace Config;


use CodeIgniter\Database\Config;

class Database extends Config
{
    public string $filesPath = APPPATH . 'Database' . DIRECTORY_SEPARATOR;

    public string $defaultGroup = 'default';

    public array $default = [
        'DSN'        => '',
        'hostname'   => 'localhost',
        'username'   => 'postgres',
        'password'   => '',
        'database'   => 'kpi_socolaitl',
        'schema'     => 'public',
        'DBDriver'   => 'Postgre',
        'DBPrefix'   => '',
        'pConnect'   => false,
        'DBDebug'    => true,
        'charset'    => 'utf8',
        'swapPre'    => '',
        'failover'   => [],
        'port'       => 5432,
        'dateFormat' => [
            'date'     => 'Y-m-d',
            'datetime' => 'Y-m-d H:i:s',
            'time'     => 'H:i:s',
        ],
    ];

    public array $tests = [
        'DSN'        => '',
        'hostname'   => '127.0.0.1',
        'username'   => '',
        'password'   => '',
        'database'   => ':memory:',
        'DBDriver'   => 'SQLite3',
        'DBPrefix'   => 'db_',
        'pConnect'   => false,
        'DBDebug'    => true,
        'charset'    => 'utf8',
        'DBCollat'   => '',
        'swapPre'    => '',
        'failover'   => [],
        'port'       => 3306,
        'foreignKeys' => true,
        'busyTimeout' => 1000,
        'synchronous' => null,
        'dateFormat' => [
            'date'     => 'Y-m-d',
            'datetime' => 'Y-m-d H:i:s',
            'time'     => 'H:i:s',
        ],
    ];

    public function __construct()
    {
        parent::__construct();

        // Load database settings from .env
        $this->default['hostname'] = env(
            'database.default.hostname',
            'localhost'
        );

        $this->default['username'] = env(
            'database.default.username',
            'postgres'
        );

        $this->default['password'] = env(
            'database.default.password',
            ''
        );

        $this->default['database'] = env(
            'database.default.database',
            'kpi_socolaitl'
        );

        $this->default['port'] = (int) env(
            'database.default.port',
            5432
        );

        // Use tests database during automated tests
        if (ENVIRONMENT === 'testing') {
            $this->defaultGroup = 'tests';
        }
    }
}