<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Str;

class RichText
{
    public static function render(?string $text): string
    {
        $text ??= '';
        if ($text !== '' && !preg_match('/<\/?(?:p|div|br|h[1-6]|strong|b|em|i|u|s|blockquote|ul|ol|li|a|img|hr|pre|code|table|thead|tbody|tr|th|td)\b/i', $text)) {
            $text = Str::markdown($text, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
        }

        $document = new DOMDocument();
        $document->loadHTML('<?xml encoding="UTF-8"><html><body>'.$text.'</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $body = $document->getElementsByTagName('body')->item(0);
        if (!$body) {
            return '';
        }
        $elements = (new DOMXPath($document))->query('.//*', $body);
        $allowed = ['p', 'div', 'br', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'strong', 'b', 'em', 'i', 'u', 's',
            'blockquote', 'ul', 'ol', 'li', 'a', 'img', 'hr', 'pre', 'code', 'table', 'thead',
            'tbody', 'tr', 'th', 'td'];

        foreach ($elements as $element) {
            if (in_array($element->tagName, ['script', 'style', 'iframe', 'object', 'svg', 'math', 'template'], true)) {
                $element->parentNode?->removeChild($element);
                continue;
            }
            if (!in_array($element->tagName, $allowed, true)) {
                $parent = $element->parentNode;
                if ($parent) {
                    while ($element->firstChild) {
                        $parent->insertBefore($element->firstChild, $element);
                    }
                    $parent->removeChild($element);
                }
                continue;
            }
            self::cleanAttributes($element);
        }

        $html = '';
        foreach ($body->childNodes as $child) {
            $html .= $document->saveHTML($child);
        }

        // Normalize loose top-level text and <br><br> into proper <p> blocks across the whole site
        if ($html !== '' && !preg_match('/^\s*<(?:p|h[1-6]|ul|ol|blockquote|pre|table|div)\b/i', $html) || str_contains($html, '<br><br>')) {
            $html = self::normalizeParagraphs($html);
        }

        return $html;
    }

    private static function normalizeParagraphs(string $html): string
    {
        $doc = new DOMDocument();
        $doc->loadHTML('<?xml encoding="UTF-8"><html><body>'.$html.'</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $body = $doc->getElementsByTagName('body')->item(0);
        if (!$body) {
            return $html;
        }

        $blockTags = ['p', 'div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'blockquote', 'pre', 'table', 'hr'];
        $out = $doc->createElement('div');
        $currentP = null;

        $flushP = static function () use (&$currentP, $out): void {
            if (!$currentP) {
                return;
            }
            while ($currentP->firstChild && strtolower($currentP->firstChild->nodeName) === 'br') {
                $currentP->removeChild($currentP->firstChild);
            }
            while ($currentP->lastChild && strtolower($currentP->lastChild->nodeName) === 'br') {
                $currentP->removeChild($currentP->lastChild);
            }
            if (trim($currentP->textContent) !== '' || $currentP->getElementsByTagName('img')->length > 0) {
                $out->appendChild($currentP);
            }
            $currentP = null;
        };

        $nodes = iterator_to_array($body->childNodes);
        $count = count($nodes);
        for ($i = 0; $i < $count; $i++) {
            $node = $nodes[$i];
            if ($node instanceof DOMElement && in_array(strtolower($node->tagName), $blockTags, true)) {
                $flushP();
                while ($node->firstChild && strtolower($node->firstChild->nodeName) === 'br') {
                    $node->removeChild($node->firstChild);
                }
                while ($node->lastChild && strtolower($node->lastChild->nodeName) === 'br') {
                    $node->removeChild($node->lastChild);
                }
                if (strtolower($node->tagName) === 'hr' || trim($node->textContent) !== '' || $node->getElementsByTagName('img')->length > 0) {
                    $out->appendChild($node);
                }
                continue;
            }
            if ($node instanceof DOMElement && strtolower($node->tagName) === 'br') {
                $next = $nodes[$i + 1] ?? null;
                while ($next && $next->nodeType === XML_TEXT_NODE && trim($next->textContent) === '') {
                    $i++;
                    $next = $nodes[$i + 1] ?? null;
                }
                if ($next instanceof DOMElement && strtolower($next->tagName) === 'br') {
                    $flushP();
                    $i++;
                    continue;
                }
                if ($currentP) {
                    $currentP->appendChild($node);
                }
                continue;
            }
            if ($node->nodeType === XML_TEXT_NODE && trim($node->textContent) === '' && !$currentP) {
                continue;
            }
            if (!$currentP) {
                $currentP = $doc->createElement('p');
            }
            $currentP->appendChild($node);
        }
        $flushP();

        $result = '';
        foreach ($out->childNodes as $child) {
            $result .= $doc->saveHTML($child);
        }
        return $result;
    }

    private static function cleanAttributes(DOMElement $element): void
    {
        foreach (iterator_to_array($element->attributes) as $attribute) {
            $name = $attribute->name;
            $value = $attribute->value;
            $allowed = match (true) {
                $name === 'style' => preg_match('/^text-align:\s*(left|right|center|justify);?$/i', $value),
                $name === 'href' && $element->tagName === 'a' => self::safeUrl($value, true),
                $name === 'src' && $element->tagName === 'img' => self::safeUrl($value, false),
                $name === 'alt' && $element->tagName === 'img' => true,
                default => false,
            };
            if (!$allowed) {
                $element->removeAttributeNode($attribute);
            }
        }
    }

    private static function safeUrl(string $value, bool $isLink): bool
    {
        if (preg_match('~[\x00-\x20\x5c]~', $value)) {
            return false;
        }

        return preg_match('~^https?://[^/]+~i', $value)
            || preg_match('~^/(?!/)~', $value)
            || ($isLink && (str_starts_with($value, '#') || preg_match('~^(?:mailto:|tel:)~i', $value)));
    }
}
