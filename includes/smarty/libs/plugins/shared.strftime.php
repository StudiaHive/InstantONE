<?php
/**
 * Replacement for strftime(), deprecated since PHP 8.1.
 * Maps the common strftime() specifiers to date().
 */
if (!function_exists('smarty_strftime')) {
function smarty_strftime($format, $timestamp = null)
{
    $timestamp = ($timestamp === null) ? time() : (int) $timestamp;
    $map = array(
        'a' => 'D', 'A' => 'l', 'b' => 'M', 'B' => 'F', 'h' => 'M', 'c' => 'D M j H:i:s Y',
        'C' => null, 'd' => 'd', 'D' => 'm/d/y', 'e' => null, 'F' => 'Y-m-d', 'G' => 'o', 'g' => null,
        'H' => 'H', 'I' => 'h', 'j' => 'z', 'k' => null, 'l' => null, 'm' => 'm', 'M' => 'i',
        'n' => null, 'p' => 'A', 'P' => 'a', 'r' => 'h:i:s A', 'R' => 'H:i', 's' => 'U', 'S' => 's',
        't' => null, 'T' => 'H:i:s', 'u' => 'N', 'U' => 'W', 'V' => 'W', 'w' => 'w', 'W' => 'W',
        'x' => 'm/d/y', 'X' => 'H:i:s', 'y' => 'y', 'Y' => 'Y', 'z' => 'O', 'Z' => 'T', '%' => null,
    );
    return preg_replace_callback('/%([-_0^#]?)([a-zA-Z%])/', function ($m) use ($map, $timestamp) {
        $c = $m[2];
        if (!array_key_exists($c, $map)) { return $m[0]; }
        switch ($c) {
            case 'C': $v = sprintf('%02d', intdiv((int) date('Y', $timestamp), 100)); break;
            case 'e': $v = sprintf('%2d', date('j', $timestamp)); break;
            case 'g': $v = substr(date('o', $timestamp), -2); break;
            case 'j': $v = sprintf('%03d', (int) date('z', $timestamp) + 1); break;
            case 'k': $v = sprintf('%2d', date('G', $timestamp)); break;
            case 'l': $v = sprintf('%2d', date('g', $timestamp)); break;
            case 'n': return "\n";
            case 't': return "\t";
            case '%': return '%';
            default:  $v = date($map[$c], $timestamp);
        }
        if ($m[1] === '-' && ctype_digit(trim($v))) { $v = (string) (int) $v; }
        return $v;
    }, (string) $format);
}
}
