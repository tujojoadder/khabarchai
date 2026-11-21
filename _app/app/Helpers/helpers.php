<?php

use Illuminate\Support\Str;

if (! function_exists('generate_unique_username')) {
    /**
     * Given a name, generate a unique English slug-style username
     * for the given model + column.
     */
    function generate_unique_username(string $modelClass, string $name, string $column = 'user_name'): string
    {
        $base = Str::slug(Str::ascii($name), '_');

        if (blank($base)) {
            $base = 'user';
        }

        $username = $base;
        $counter = 1;

        while ($modelClass::where($column, $username)->exists()) {
            $username = $base.'_'.$counter;
            $counter++;
        }

        return $username;
    }
}
