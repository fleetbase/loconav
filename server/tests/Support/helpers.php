<?php

/*
 * This package's dev install has the illuminate/* components that core-api and Fleet-Ops
 * need, but not laravel/framework, so the framework's global helpers and the
 * Foundation traits core-api's base controller uses are missing. These stand-ins only
 * apply when the real ones are absent, so a full Laravel install is left alone.
 */

use Illuminate\Container\Container;

foreach ([
    'Illuminate\Foundation\Auth\Access\AuthorizesRequests',
    'Illuminate\Foundation\Bus\DispatchesJobs',
    'Illuminate\Foundation\Validation\ValidatesRequests',
] as $trait) {
    if (!trait_exists($trait)) {
        $namespace = substr($trait, 0, strrpos($trait, '\\'));
        $name      = substr($trait, strrpos($trait, '\\') + 1);
        eval("namespace {$namespace}; trait {$name} {}");
    }
}

if (!function_exists('app')) {
    function app($abstract = null, array $parameters = [])
    {
        $container = Container::getInstance();

        return $abstract === null ? $container : $container->make($abstract, $parameters);
    }
}

if (!function_exists('config')) {
    function config($key = null, $default = null)
    {
        $config = Container::getInstance()->make('config');

        if ($key === null) {
            return $config;
        }

        if (is_array($key)) {
            $config->set($key);

            return null;
        }

        return $config->get($key, $default);
    }
}

if (!function_exists('response')) {
    function response()
    {
        return Container::getInstance()->make(Illuminate\Contracts\Routing\ResponseFactory::class);
    }
}

if (!function_exists('url')) {
    function url($path = null, $parameters = [], $secure = null)
    {
        return 'https://api.fleetbase.test/' . ltrim((string) $path, '/');
    }
}

if (!function_exists('now')) {
    function now($tz = null)
    {
        return Illuminate\Support\Carbon::now($tz);
    }
}
