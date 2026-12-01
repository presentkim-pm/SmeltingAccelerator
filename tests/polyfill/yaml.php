<?php

/**
 * Test-only, minimal pure-PHP stand-in for yaml_parse() of ext-yaml.
 *
 * It only understands "key: value" documents with one level of indented maps (what the plugin.yml and config.yml
 * files used in the tests are made of), with integers, floats, booleans and quoted / unquoted strings. It is NEVER defined when the real extension is available.
 */

declare(strict_types=1);

if(!function_exists('yaml_parse')){
    /** @return array<string, mixed>|false */
    function yaml_parse(string $input) : array|false{
        $result = [];
        $parent = null;
        foreach(preg_split('/\R/', $input) as $rawLine){
            $line = trim($rawLine);
            if($line === '' || $line === '---' || $line === '...' || str_starts_with($line, '#')){
                continue;
            }
            if(!preg_match('/^([A-Za-z0-9_-]+):\s*(.*)$/', $line, $m)){
                return false;
            }
            $indented = $rawLine[0] === ' ';
            if($indented && $parent === null){
                return false;
            }
            if(!$indented){
                $parent = null;
                if($m[2] === ''){
                    $parent = $m[1];
                    $result[$parent] = [];
                    continue;
                }
            }
            $value = $m[2];
            if(preg_match('/^(["\'])(.*)\1$/', $value, $q)){
                $value = $q[2];
            }elseif(preg_match('/^-?\d+$/', $value)){
                $value = (int) $value;
            }elseif(is_numeric($value)){
                $value = (float) $value;
            }elseif($value === 'true' || $value === 'false'){
                $value = $value === 'true';
            }
            if($indented){
                $result[$parent][$m[1]] = $value;
            }else{
                $result[$m[1]] = $value;
            }
        }
        return $result;
    }
}
