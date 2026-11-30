<?php

namespace Tualo\Office\CMS\CMSMiddleware;

use Tualo\Office\Basic\TualoApplication as App;

class Session
{
    public function db()
    {
        return App::get('session')->getDB();
    }
    public function get($key, $default = false): mixed
    {
        return isset($_SESSION[$key]) ? $_SESSION[$key] : $default;
    }
    public function has($key): bool
    {
        return isset($_SESSION[$key]);
    }
    public function id(): string
    {
        @session_start();
        return session_id();
    }
    public function set($key, $value): Session
    {
        @session_start();

        $_SESSION[$key] = $value;
        // Änderung sofort persistieren (Write-Through): der Redis-Session-Handler
        // schreibt sonst erst am Skriptende; parallele Requests ohne Session-Locking
        // können den neuen Stand dann mit ihrem veralteten überschreiben (Lost Update).
        // Ein folgender set()/delete()/clear() öffnet die Session automatisch erneut.
        @session_write_close();
        return $this;
    }

    public function delete($key): Session
    {
        @session_start();
        if (isset($_SESSION[$key])) unset($_SESSION[$key]);
        @session_write_close();
        return $this;
    }

    public function clear(): Session
    {
        @session_start();
        $_SESSION = [];
        @session_write_close();
        return $this;
    }

    public static function run(&$request, &$result)
    {
        $result['session'] = new Session();
    }
}
