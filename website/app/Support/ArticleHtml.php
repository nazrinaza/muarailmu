<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/** Senarai tag yang dibenarkan dalam artikel. Tiada style, class, gambar luar atau skrip. */
final class ArticleHtml
{
    public static function clean(?string $html): string
    {
        $config = (new HtmlSanitizerConfig)
            ->allowElement('a', ['href'])
            ->allowLinkSchemes(['https', 'http', 'mailto'])
            ->allowRelativeLinks()
            ->withMaxInputLength(200_000);

        foreach (['p', 'br', 'strong', 'em', 'u', 's', 'sup', 'sub', 'h2', 'h3', 'ul', 'ol', 'li', 'blockquote'] as $tag) {
            $config = $config->allowElement($tag);
        }

        return (new HtmlSanitizer($config))->sanitize((string) $html);
    }
}
