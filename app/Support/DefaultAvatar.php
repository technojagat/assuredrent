<?php

namespace App\Support;

/**
 * add/update by tanmay das 06-11-26: the grey "no profile picture" avatar, embedded as a data: URI so it always
 * shows -- even on a server where public/images/default-avatar.svg was never uploaded (it 404'd on the live
 * site). Same drawing as that file. Used for tenants and landlords alike.
 */
class DefaultAvatar
{
    private const SVG = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" width="64" height="64">'
        . '<rect width="64" height="64" fill="#e9ecef"/>'
        . '<circle cx="32" cy="25" r="11" fill="#adb5bd"/>'
        . '<path d="M10 60c0-12.2 9.8-20 22-20s22 7.8 22 20z" fill="#adb5bd"/>'
        . '</svg>';

    public static function url(): string
    {
        return 'data:image/svg+xml;base64,' . base64_encode(self::SVG);
    }
}
