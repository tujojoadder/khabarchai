<?php
namespace App\Support;
class Seo
{
    public static function url(string $path = ''): string
    {
        return rtrim((string) config('seo.url'), '/').'/'.ltrim($path, '/');
    }
    public static function route(string $name, array $parameters = []): string
    {
        return self::url(route($name, $parameters, false));
    }
    public static function description(?string $text, ?string $fallback = null): string
    {
        return \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags($text ?: ($fallback ?: config('seo.description'))))), 165, '…');
    }
}
