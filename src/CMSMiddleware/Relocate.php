<?php

namespace Tualo\Office\CMS\CMSMiddleware;


class Relocate
{
    public static function request(): mixed
    {
        return function (string $path): mixed {
            header("Location: " . $path);
            exit();
        };
    }



    public static function run(array &$request, mixed &$result)
    {
        $result['relocate'] = Relocate::request();
    }
}
