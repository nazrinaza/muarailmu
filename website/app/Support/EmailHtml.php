<?php

namespace App\Support;

/** Isi buletin melalui penapis yang sama dengan artikel, kemudian disesuaikan untuk emel. */
final class EmailHtml
{
    /** Satu baris: baris kosong akan membuat Markdown menganggap HTML sudah tamat. */
    public static function body(string $html): string
    {
        return preg_replace('/\s+/u', ' ', self::absolute($html));
    }

    public static function plain(string $html): string
    {
        $text = preg_replace('/<a [^>]*?href="([^"]*)"[^>]*>(.*?)<\/a>/su', '$2 ($1)', self::absolute($html));
        $text = preg_replace(['/<li>/', '/<br\s*\/?>|<\/li>/', '/<\/(p|h2|h3|blockquote|ul|ol)>/'], ['- ', "\n", "\n\n"], $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace("/\n{3,}/", "\n\n", $text));
    }

    private static function absolute(string $html): string
    {
        return preg_replace('/href="\/(?!\/)/', 'href="'.rtrim(config('app.url'), '/').'/', ArticleHtml::clean($html));
    }
}
