<?php

namespace App\Support;

/**
 * add/update by tanmay das 06-11-26: the three legal pages shown as popups from the homepage footer
 * (Privacy Policy, Terms & Conditions, Cookie Policy). Heading + content are managed on admin -> Legal Pages
 * and stored in `settings` (LEGAL_<KEY>_TITLE / _CONTENT / _UPDATED_AT).
 *
 * Content is plain text with a tiny, fully escaped format (no raw HTML is ever rendered):
 *   blank line   -> new paragraph
 *   "## Heading" -> sub-heading
 *   "- item"     -> bullet list item ("* item" works too)
 */
class LegalPages
{
    public const PAGES = [
        'privacy' => [
            'title'   => 'Privacy Policy',
            'content' => 'Our privacy policy has not been published yet.',
            'icon'    => 'fas fa-user-shield',
        ],
        'terms' => [
            'title'   => 'Terms & Conditions',
            'content' => 'Our terms & conditions have not been published yet.',
            'icon'    => 'fas fa-file-contract',
        ],
        'cookie' => [
            'title'   => 'Cookie Policy',
            'content' => 'Our cookie policy has not been published yet.',
            'icon'    => 'fas fa-cookie-bite',
        ],
    ];

    public const TITLE_MAX   = 120;
    public const CONTENT_MAX = 60000;

    public static function settingKey(string $page, string $field): string
    {
        return 'LEGAL_' . strtoupper($page) . '_' . strtoupper($field);
    }

    /** @return array{key:string,title:string,content:string,updated_at:?string,icon:string} */
    public static function get(string $page): array
    {
        $def = self::PAGES[$page];
        $title = trim((string) Settings::get(self::settingKey($page, 'title'), ''));
        $content = trim((string) Settings::get(self::settingKey($page, 'content'), ''));

        return [
            'key'        => $page,
            'title'      => $title !== '' ? $title : $def['title'],
            'content'    => $content !== '' ? $content : $def['content'],
            'updated_at' => Settings::get(self::settingKey($page, 'updated_at')) ?: null,
            'icon'       => $def['icon'],
        ];
    }

    /** @return array<string, array> every page, in footer order */
    public static function all(): array
    {
        $out = [];
        foreach (array_keys(self::PAGES) as $page) {
            $out[$page] = self::get($page);
        }
        return $out;
    }

    /** Escaped HTML for the popup body. */
    public static function render(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $html = '';
        $para = [];
        $list = [];

        $flushPara = function () use (&$para, &$html) {
            if ($para) {
                $html .= '<p>' . implode('<br>', array_map('e', $para)) . '</p>';
                $para = [];
            }
        };
        $flushList = function () use (&$list, &$html) {
            if ($list) {
                $html .= '<ul>' . implode('', array_map(fn ($i) => '<li>' . e($i) . '</li>', $list)) . '</ul>';
                $list = [];
            }
        };

        foreach (explode("\n", $text) as $line) {
            $t = trim($line);
            if ($t === '') {
                $flushPara();
                $flushList();
            } elseif (preg_match('/^#{1,3}\s+(.+)$/u', $t, $m)) {
                $flushPara();
                $flushList();
                $html .= '<h6 class="legal-subheading">' . e($m[1]) . '</h6>';
            } elseif (preg_match('/^[-*]\s+(.+)$/u', $t, $m)) {
                $flushPara();
                $list[] = $m[1];
            } else {
                $flushList();
                $para[] = $t;
            }
        }
        $flushPara();
        $flushList();

        return $html;
    }
}
