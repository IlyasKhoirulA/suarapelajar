<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use DOMXPath;

final class NewsContentSanitizer
{
    private const ALLOWED_ELEMENTS = [
        'a', 'b', 'blockquote', 'br', 'em', 'h1', 'h2', 'h3', 'i', 'li', 'ol', 'p', 'strong', 'u', 'ul',
    ];

    private const DROP_CONTENT_ELEMENTS = [
        'audio', 'button', 'embed', 'form', 'iframe', 'input', 'math', 'meta', 'object', 'script', 'source',
        'style', 'svg', 'template', 'textarea', 'video',
    ];

    public function sanitize(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        if (! preg_match('/<\/?[a-z][a-z0-9:-]*(?:\s|\/?>)/i', $html)) {
            return '<p>'.nl2br($this->escape($html), false).'</p>';
        }

        $previousErrorSetting = libxml_use_internal_errors(true);

        try {
            $document = new DOMDocument('1.0', 'UTF-8');
            $loaded = $document->loadHTML(
                '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="news-content">'.$html.'</div></body></html>',
                LIBXML_NONET | LIBXML_HTML_NODEFDTD,
            );

            if (! $loaded) {
                return $this->escape($html);
            }

            $wrapper = (new DOMXPath($document))->query('//*[@id="news-content"]')?->item(0);
            if (! $wrapper instanceof DOMElement) {
                return $this->escape($html);
            }

            return $this->sanitizeChildren($wrapper);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorSetting);
        }
    }

    private function sanitizeNode(DOMNode $node): string
    {
        if ($node instanceof DOMText) {
            return $this->escape($node->nodeValue ?? '');
        }

        if (! $node instanceof DOMElement) {
            return '';
        }

        $tag = strtolower($node->tagName);
        if (in_array($tag, self::DROP_CONTENT_ELEMENTS, true)) {
            return '';
        }

        if ($tag === 'ol' || $tag === 'ul') {
            return $this->sanitizeList($node, $tag);
        }

        $children = $this->sanitizeChildren($node);
        if (! in_array($tag, self::ALLOWED_ELEMENTS, true)) {
            return $children;
        }

        if ($tag === 'br') {
            return '<br>';
        }

        if ($tag === 'a') {
            $href = $this->safeHref($node->getAttribute('href'));

            return $href === null
                ? $children
                : '<a href="'.$this->escape($href).'" rel="noopener noreferrer">'.$children.'</a>';
        }

        return '<'.$tag.'>'.$children.'</'.$tag.'>';
    }

    private function sanitizeChildren(DOMNode $node): string
    {
        $safeHtml = '';
        foreach ($node->childNodes as $child) {
            $safeHtml .= $this->sanitizeNode($child);
        }

        return $safeHtml;
    }

    private function sanitizeList(DOMElement $list, string $tag): string
    {
        $groups = [];

        foreach ($list->childNodes as $child) {
            if (! $child instanceof DOMElement || strtolower($child->tagName) !== 'li') {
                continue;
            }

            $itemTag = $tag === 'ol' && strtolower($child->getAttribute('data-list')) === 'bullet'
                ? 'ul'
                : $tag;
            $lastIndex = array_key_last($groups);
            if ($lastIndex === null || $groups[$lastIndex]['tag'] !== $itemTag) {
                $groups[] = ['tag' => $itemTag, 'items' => []];
                $lastIndex = array_key_last($groups);
            }

            $groups[$lastIndex]['items'][] = '<li>'.$this->sanitizeChildren($child).'</li>';
        }

        $safeHtml = '';
        foreach ($groups as $group) {
            $safeHtml .= '<'.$group['tag'].'>'.implode('', $group['items']).'</'.$group['tag'].'>';
        }

        return $safeHtml;
    }

    private function safeHref(string $href): ?string
    {
        $href = trim(html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($href === '' || preg_match('/[\x00-\x20\x7f]/', $href)) {
            return null;
        }

        $scheme = parse_url($href, PHP_URL_SCHEME);
        if (! is_string($scheme) || ! in_array(strtolower($scheme), ['http', 'https', 'mailto', 'tel'], true)) {
            return null;
        }

        return $href;
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
