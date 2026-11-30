<?php

namespace Tualo\Office\CMS\CMSMiddleware;

use Tualo\Office\Basic\TualoApplication as App;

class UserData
{
    private  bool $initalized = false;

    private  string $host = '127.0.0.1';
    private  int $port = 6379;
    private  int $db = 1;
    private  string $prefix = 'otk';
    private  int $keyLength = 36; // characters
    private  int $lifetime = 1442; // seconds
    private  string $redisKey = '';

    private  mixed $userdata = [];

    public function __construct()
    {
        @session_start();
        $this->initialize();
        if (!isset($_SESSION['userdatakey'])) {
            $_SESSION['userdatakey'] = bin2hex(random_bytes($this->keyLength / 2));
        }
        $this->redisKey = $this->prefix . '_' . $_SESSION['userdatakey'];
    }

    private function initialize(): void
    {
        if (!$this->initalized) {
            $this->host = App::configuration('cmsuserdata', 'redis_host', '127.0.0.1');
            $this->port = App::configuration('cmsuserdata', 'redis_port', 6379);
            $this->db = App::configuration('cmsuserdata', 'redis_db', 1);
            $this->prefix = App::configuration('cmsuserdata', 'key_prefix', 'ud_');
            $this->keyLength = App::configuration('cmsuserdata', 'key_length', 36);
            $this->lifetime = App::configuration('cmsuserdata', 'key_lifetime', 1442);
            $this->initalized = true;
        }
    }

    private function getRedis(): \Redis
    {
        $redis = new \Redis();
        $redis->connect($this->host, $this->port);
        $redis->select($this->db);
        return $redis;
    }


    public function set(string $key = '', string $value = ''): string
    {
        $redis = $this->getRedis();
        $this->userdata[$key] = $value;

        $redis->setex($this->redisKey, $this->lifetime, json_encode($this->userdata));
        return $key;
    }
    public function get(string $key = '', $default = false): mixed
    {
        $redis = $this->getRedis();
        $data = $redis->get($this->redisKey);
        if ($data === false) return $default;
        $this->userdata = json_decode($data, true);
        return $this->userdata[$key] ?? $default;
    }

    public function getAll(): mixed
    {
        $redis = $this->getRedis();
        $data = $redis->get($this->redisKey);
        if ($data === false) return [];
        $this->userdata = json_decode($data, true);
        return $this->userdata;
    }








    public static function run(array &$request, mixed &$result)
    {
        $result['userdata'] = new UserData();
    }
}
