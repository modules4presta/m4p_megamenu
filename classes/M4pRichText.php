<?php

/**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Formatted text of a panel block: bold, italics, lists, paragraphs and links.
 * Everything else is dropped on save, so the storefront prints only markup
 * this class rebuilt itself.
 */
class M4pRichText
{
    public const MAX_LENGTH = 4000;

    /** Allowed elements and the element each one is written as. */
    private const TAGS = [
        'p' => 'p', 'br' => 'br', 'strong' => 'strong', 'b' => 'strong',
        'em' => 'em', 'i' => 'em', 'ul' => 'ul', 'ol' => 'ol', 'li' => 'li', 'a' => 'a',
    ];

    /** Elements dropped together with their content. */
    private const DROP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'template', 'svg', 'math', 'noscript', 'textarea', 'select'];

    /**
     * @param string $html
     *
     * @return string markup made only of the allowed elements and safe links
     */
    public static function clean(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML(
            '<?xml encoding="UTF-8"><div id="m4p-root">' . mb_substr($html, 0, self::MAX_LENGTH * 4) . '</div>',
            LIBXML_NONET | LIBXML_HTML_NODEFDTD | LIBXML_HTML_NOIMPLIED,
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementById('m4p-root');
        if ($root === null) {
            return '';
        }

        $out = trim(self::children($root));

        return mb_strlen($out) > self::MAX_LENGTH ? '' : $out;
    }

    /**
     * @param DOMNode $node
     *
     * @return string
     */
    private static function children(DOMNode $node): string
    {
        $out = '';
        foreach ($node->childNodes as $child) {
            $out .= self::node($child);
        }

        return $out;
    }

    /**
     * @param DOMNode $node
     *
     * @return string
     */
    private static function node(DOMNode $node): string
    {
        if ($node instanceof DOMText) {
            return htmlspecialchars($node->nodeValue ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        if (!$node instanceof DOMElement) {
            return '';
        }

        $name = strtolower($node->nodeName);
        if (in_array($name, self::DROP_WITH_CONTENT, true)) {
            return '';
        }
        if (!isset(self::TAGS[$name])) {
            return self::children($node);
        }

        $tag = self::TAGS[$name];
        if ($tag === 'br') {
            return '<br>';
        }
        if ($tag === 'a') {
            return self::link($node);
        }

        return '<' . $tag . '>' . self::children($node) . '</' . $tag . '>';
    }

    /**
     * A link keeps only a safe address; one without it keeps its text.
     *
     * @param DOMElement $node
     *
     * @return string
     */
    private static function link(DOMElement $node): string
    {
        $text = self::children($node);
        $href = self::url($node->getAttribute('href'));
        if ($href === '') {
            return $text;
        }

        $blank = $node->getAttribute('target') === '_blank';

        return '<a href="' . htmlspecialchars($href, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '"'
            . ($blank ? ' target="_blank" rel="noopener noreferrer"' : '') . '>' . $text . '</a>';
    }

    /**
     * An address a panel may link to: http(s), mailto, tel, or a path of the shop.
     *
     * @param string $url
     *
     * @return string the address, or '' when it is not allowed
     */
    public static function url(string $url): string
    {
        $url = trim(preg_replace('/[\x00-\x1F\x7F\s]+/u', '', $url) ?? '');
        if ($url === '' || mb_strlen($url) > 500 || strpos($url, '\\') !== false) {
            return '';
        }
        if (preg_match('~^/(?!/)~', $url) || preg_match('~^#[\w-]*$~', $url)) {
            return $url;
        }
        if (preg_match('~^(https?)://[^\s/?#]+~i', $url) && filter_var($url, FILTER_VALIDATE_URL)) {
            return $url;
        }
        if (preg_match('~^mailto:[^@\s]+@[^@\s]+$~i', $url) || preg_match('~^tel:\+?[0-9 ()-]{3,24}$~i', $url)) {
            return $url;
        }

        return '';
    }
}
