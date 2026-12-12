<?php

namespace App\Support;

/**
 * A paragraph that holds nothing but one link (a Markdown line like "[Create your password](url)")
 * becomes a button in the brand colour. Styles are inline because many mail apps drop <style>.
 */
class EmailButtons
{
    public static function apply(string $html, string $color): string
    {
        $color = preg_match('/^#[0-9a-f]{6}$/i', $color) ? $color : '#2563eb';

        return (string) preg_replace_callback(
            '~<p>\s*<a href="([^"]+)"( title="[^"]*")?>([^<]+)</a>\s*</p>~u',
            fn ($m) => '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:6px 0 18px;"><tr>'
                .'<td style="border-radius:10px;background-color:'.$color.';">'
                .'<a href="'.$m[1].'"'.$m[2].' style="display:inline-block;padding:11px 22px;border-radius:10px;background-color:'.$color.';color:#ffffff;font-size:15px;font-weight:600;line-height:1.2;text-decoration:none;">'.$m[3].'</a>'
                .'</td></tr></table>',
            $html,
        );
    }
}
