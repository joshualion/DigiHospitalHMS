<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Support\Str;

final class ArticleBody
{
    private const TAGS = ['p', 'br', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'strong', 'b', 'em', 'i', 'u', 's', 'del', 'ul', 'ol', 'li', 'blockquote', 'hr', 'a', 'img', 'figure', 'figcaption', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'pre', 'code', 'span', 'div'];

    public static function render(array $content): string
    {
        $body = (string) ($content['body'] ?? '');

        return ($content['body_format'] ?? 'markdown') === 'html'
            ? self::sanitize($body)
            : Str::markdown($body, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    public static function sanitize(string $html): string
    {
        $document = new DOMDocument;
        $document->loadHTML('<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>'.$html.'</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $body = $document->getElementsByTagName('body')->item(0);

        return $body ? self::children($body) : '';
    }

    private static function children(DOMNode $node): string
    {
        $result = '';
        foreach ($node->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                $result .= e($child->nodeValue);
            } elseif ($child instanceof DOMElement) {
                $result .= self::element($child);
            }
        }

        return $result;
    }

    private static function element(DOMElement $node): string
    {
        $tag = strtolower($node->tagName);
        if (! in_array($tag, self::TAGS, true)) {
            return '';
        }

        $attributes = '';
        if ($tag === 'a' && self::safeUrl($node->getAttribute('href'))) {
            $attributes .= ' href="'.e($node->getAttribute('href')).'"';
        }
        if ($tag === 'img') {
            $src = $node->getAttribute('src');
            if (! preg_match('~^/public-site/media/[1-9][0-9]*$~D', $src)) {
                return '';
            }
            $attributes .= ' src="'.e($src).'" alt="'.e($node->getAttribute('alt')).'"';
        }
        if (in_array($tag, ['p', 'div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true)
            && preg_match('/^\s*text-align:\s*(left|center|right|justify)\s*;?\s*$/iD', $node->getAttribute('style'), $match)) {
            $attributes .= ' style="text-align:'.strtolower($match[1]).'"';
        }
        if (in_array($tag, ['td', 'th'], true)) {
            foreach (['colspan', 'rowspan'] as $attribute) {
                $value = $node->getAttribute($attribute);
                if (preg_match('/^[1-9][0-9]?$/D', $value)) {
                    $attributes .= ' '.$attribute.'="'.$value.'"';
                }
            }
        }

        return '<'.$tag.$attributes.'>'.(in_array($tag, ['br', 'hr', 'img'], true) ? '' : self::children($node).'</'.$tag.'>');
    }

    private static function safeUrl(string $url): bool
    {
        if ($url === '' || preg_match('/[\x00-\x20\x7f\\\\]/', $url)) {
            return false;
        }

        return preg_match('~^(https?://|mailto:|tel:|/(?!/)|#)~i', $url) === 1;
    }
}
