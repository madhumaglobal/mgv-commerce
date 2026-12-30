<?php

namespace App\Core\Themes;

use Closure;
use Illuminate\Validation\Rule;

/**
 * Admin-managed storefront appearance: defaults, presets, validation and safe rendering values.
 */
final class StoreAppearance
{
    /**
     * @var array<string, string>
     */
    public const COLORS = [
        'primary' => 'Primary',
        'secondary' => 'Secondary',
        'text' => 'Text',
        'background' => 'Page background',
        'surface' => 'Cards and panels',
        'border' => 'Borders',
        'header_background' => 'Header background',
        'header_text' => 'Header text',
        'footer_background' => 'Footer background',
        'footer_text' => 'Footer text',
    ];

    /**
     * Keys match the font aliases declared in vite.config.js.
     *
     * @var array<string, array{label: string, family: string, fallback: string}>
     */
    public const FONTS = [
        'inter' => ['label' => 'Inter', 'family' => 'Inter', 'fallback' => 'sans'],
        'dm-sans' => ['label' => 'DM Sans', 'family' => 'DM Sans', 'fallback' => 'sans'],
        'manrope' => ['label' => 'Manrope', 'family' => 'Manrope', 'fallback' => 'sans'],
        'plus-jakarta-sans' => ['label' => 'Plus Jakarta Sans', 'family' => 'Plus Jakarta Sans', 'fallback' => 'sans'],
        'instrument-sans' => ['label' => 'Instrument Sans', 'family' => 'Instrument Sans', 'fallback' => 'sans'],
        'poppins' => ['label' => 'Poppins', 'family' => 'Poppins', 'fallback' => 'sans'],
        'source-serif' => ['label' => 'Source Serif', 'family' => 'Source Serif 4', 'fallback' => 'serif'],
        'playfair-display' => ['label' => 'Playfair Display', 'family' => 'Playfair Display', 'fallback' => 'serif'],
        'fraunces' => ['label' => 'Fraunces', 'family' => 'Fraunces', 'fallback' => 'serif'],
        'system' => ['label' => 'System', 'family' => '', 'fallback' => 'sans'],
    ];

    /**
     * @var array<string, array<string, string>>
     */
    public const CHOICES = [
        'color_mode' => [
            'light' => 'Light',
            'dark' => 'Dark',
            'device' => 'Follow device',
            'toggle' => 'Visitor toggle',
        ],
        'radius' => [
            'none' => 'Square',
            'small' => 'Slightly rounded',
            'medium' => 'Rounded',
            'large' => 'Very rounded',
        ],
        'page_width' => [
            'narrow' => 'Narrow',
            'standard' => 'Standard',
            'wide' => 'Wide',
        ],
        'header_layout' => [
            'left' => 'Logo left',
            'centered' => 'Logo centered',
            'two_rows' => 'Two rows',
        ],
        'logo_size' => [
            'small' => 'Small',
            'medium' => 'Medium',
            'large' => 'Large',
        ],
        'search_style' => [
            'bar' => 'Search bar',
            'icon' => 'Search icon',
            'hidden' => 'Hidden',
        ],
        'footer_layout' => [
            'full' => 'Full',
            'compact' => 'Compact',
        ],
        'grid_columns' => [
            '3' => '3 columns',
            '4' => '4 columns',
            '5' => '5 columns',
        ],
        'card_style' => [
            'bordered' => 'Bordered',
            'shadow' => 'Bordered with shadow',
            'borderless' => 'Borderless',
        ],
        'image_shape' => [
            'square' => 'Square',
            'portrait' => 'Portrait',
            'landscape' => 'Landscape',
        ],
    ];

    /**
     * @var array<string, string>
     */
    public const NAV_LINKS = [
        'products' => 'Products',
        'categories' => 'Categories',
        'brands' => 'Brands',
        'contact' => 'Contact',
    ];

    /**
     * @var array<string, string>
     */
    public const FOOTER_COLUMNS = [
        'about' => 'About the store',
        'shop' => 'Shop',
        'pages' => 'Information pages',
        'contact' => 'Contact',
    ];

    /**
     * @var list<string>
     */
    private const TOGGLES = [
        'show_store_name',
        'sticky_header',
        'categories_dropdown',
        'announcement_enabled',
        'footer_show_contact',
        'footer_show_social',
    ];

    /**
     * @var array<string, int>
     */
    private const TEXTS = [
        'announcement_text' => 160,
        'announcement_link' => 500,
        'footer_description' => 500,
        'footer_copyright' => 200,
    ];

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'colors' => [
                'light' => self::presets()['madhuma']['light'],
                'dark' => self::presets()['madhuma']['dark'],
            ],
            'color_mode' => 'toggle',
            'heading_font' => 'inter',
            'body_font' => 'inter',
            'radius' => 'medium',
            'page_width' => 'standard',
            'header_layout' => 'left',
            'logo_size' => 'medium',
            'show_store_name' => false,
            'sticky_header' => true,
            'nav_links' => array_keys(self::NAV_LINKS),
            'categories_dropdown' => true,
            'search_style' => 'bar',
            'announcement_enabled' => false,
            'announcement_text' => '',
            'announcement_link' => '',
            'footer_layout' => 'full',
            'footer_description' => '',
            'footer_columns' => array_keys(self::FOOTER_COLUMNS),
            'footer_pages' => ['about', 'privacy', 'terms', 'shipping', 'returns'],
            'footer_show_contact' => true,
            'footer_show_social' => true,
            'footer_copyright' => '',
            'grid_columns' => '4',
            'card_style' => 'bordered',
            'image_shape' => 'square',
        ];
    }

    /**
     * @return array<string, array{label: string, icon?: string, light: array<string, string>, dark: array<string, string>}>
     */
    public static function presets(): array
    {
        return [
            'madhuma' => [
                'label' => 'MG',
                'icon' => (string) config('mgone.vendor_icon'),
                'light' => [
                    'primary' => '#0068D6',
                    'secondary' => '#00286E',
                    'text' => '#0B1B33',
                    'background' => '#FFFFFF',
                    'surface' => '#FFFFFF',
                    'border' => '#E2E8F2',
                    'header_background' => '#FFFFFF',
                    'header_text' => '#0B1B33',
                    'footer_background' => '#041C3A',
                    'footer_text' => '#C5D3EA',
                ],
                'dark' => [
                    'primary' => '#5CB8FF',
                    'secondary' => '#0095FA',
                    'text' => '#E6EEF9',
                    'background' => '#061226',
                    'surface' => '#0B1B33',
                    'border' => '#1E3352',
                    'header_background' => '#061226',
                    'header_text' => '#E6EEF9',
                    'footer_background' => '#041C3A',
                    'footer_text' => '#C5D3EA',
                ],
            ],
            'forest' => self::preset('Forest', '#0F6B5C', '#B45309', '#34B399', '#F59E0B'),
            'ocean' => self::preset('Ocean', '#1D4ED8', '#0E7490', '#60A5FA', '#22D3EE'),
            'graphite' => self::preset('Graphite', '#111827', '#475569', '#F3F4F6', '#94A3B8'),
            'terracotta' => self::preset('Terracotta', '#C2410C', '#0F766E', '#FB923C', '#2DD4BF'),
            'plum' => self::preset('Plum', '#7E22CE', '#BE185D', '#C084FC', '#F472B6'),
        ];
    }

    /**
     * Fill in defaults and replace any stored value that is no longer valid, so output is always safe to render.
     *
     * @param  array<string, mixed>|null  $values
     * @return array<string, mixed>
     */
    public static function normalize(?array $values): array
    {
        $values ??= [];
        $settings = self::defaults();

        foreach ($settings['colors'] as $mode => $palette) {
            foreach ($palette as $key => $default) {
                $color = $values['colors'][$mode][$key] ?? null;
                $settings['colors'][$mode][$key] = is_string($color) && self::isColor($color) ? strtoupper($color) : $default;
            }
        }

        foreach (self::CHOICES as $key => $options) {
            $choice = $values[$key] ?? null;
            if (is_scalar($choice) && array_key_exists((string) $choice, $options)) {
                $settings[$key] = (string) $choice;
            }
        }

        foreach (['heading_font', 'body_font'] as $key) {
            $font = $values[$key] ?? null;
            if (is_string($font) && isset(self::FONTS[$font])) {
                $settings[$key] = $font;
            }
        }

        foreach (self::TOGGLES as $key) {
            if (array_key_exists($key, $values) && is_scalar($values[$key])) {
                $settings[$key] = filter_var($values[$key], FILTER_VALIDATE_BOOLEAN);
            }
        }

        foreach (self::TEXTS as $key => $limit) {
            if (isset($values[$key]) && is_string($values[$key])) {
                $settings[$key] = mb_substr(trim($values[$key]), 0, $limit);
            }
        }

        if (! self::isSafeLink($settings['announcement_link'])) {
            $settings['announcement_link'] = '';
        }

        foreach ([
            'nav_links' => array_keys(self::NAV_LINKS),
            'footer_columns' => array_keys(self::FOOTER_COLUMNS),
        ] as $key => $allowed) {
            if (isset($values[$key]) && is_array($values[$key])) {
                $settings[$key] = array_values(array_intersect($allowed, $values[$key]));
            }
        }

        if (isset($values['footer_pages']) && is_array($values['footer_pages'])) {
            $settings['footer_pages'] = array_values(array_unique(array_filter($values['footer_pages'], 'is_string')));
        }

        return $settings;
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        $rules = [
            'colors' => ['required', 'array'],
            'heading_font' => ['required', Rule::in(array_keys(self::FONTS))],
            'body_font' => ['required', Rule::in(array_keys(self::FONTS))],
            'nav_links' => ['nullable', 'array'],
            'nav_links.*' => [Rule::in(array_keys(self::NAV_LINKS))],
            'footer_columns' => ['nullable', 'array'],
            'footer_columns.*' => [Rule::in(array_keys(self::FOOTER_COLUMNS))],
            'footer_pages' => ['nullable', 'array', 'max:50'],
            'footer_pages.*' => ['string', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
        ];

        foreach (['light', 'dark'] as $mode) {
            $rules["colors.{$mode}"] = ['required', 'array'];
            foreach (array_keys(self::COLORS) as $key) {
                $rules["colors.{$mode}.{$key}"] = ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'];
            }
        }

        foreach (self::CHOICES as $key => $options) {
            $rules[$key] = ['required', Rule::in(array_map('strval', array_keys($options)))];
        }

        foreach (self::TOGGLES as $key) {
            $rules[$key] = ['nullable', 'boolean'];
        }

        foreach (self::TEXTS as $key => $limit) {
            $rules[$key] = ['nullable', 'string', "max:{$limit}"];
        }

        $rules['announcement_link'][] = static function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && ! self::isSafeLink(trim($value))) {
                $fail('Enter a page path such as /products or a full address starting with https://.');
            }
        };

        return $rules;
    }

    /**
     * Convert submitted and validated form input, where unchecked boxes are absent, into settings.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function fromInput(array $input): array
    {
        foreach (self::TOGGLES as $key) {
            $input[$key] = $input[$key] ?? false;
        }

        foreach (['nav_links', 'footer_columns', 'footer_pages'] as $key) {
            $input[$key] = $input[$key] ?? [];
        }

        return self::normalize($input);
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    public static function css(array $settings): string
    {
        $radius = ['none' => '0px', 'small' => '4px', 'medium' => '8px', 'large' => '14px'][$settings['radius']];
        $width = ['narrow' => '68rem', 'standard' => '80rem', 'wide' => '96rem'][$settings['page_width']];

        $shared = [
            '--sf-font-heading' => self::fontStack($settings['heading_font']),
            '--sf-font-body' => self::fontStack($settings['body_font']),
            '--sf-radius' => $radius,
            '--sf-page-width' => $width,
        ];

        return ':root{'.self::declarations([...$shared, ...self::palette($settings['colors']['light']), 'color-scheme' => 'light']).'}'
            .':root.dark{'.self::declarations([...self::palette($settings['colors']['dark']), 'color-scheme' => 'dark']).'}';
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return list<string>
     */
    public static function fontAliases(array $settings): array
    {
        return array_values(array_diff(array_unique([$settings['body_font'], $settings['heading_font']]), ['system']));
    }

    /**
     * Pick the default logo variant that stays readable on the given background color.
     */
    public static function defaultLogoUrl(string $background): string
    {
        return asset(config(self::contrastText($background) === '#FFFFFF'
            ? 'mgv.store.default_logo_on_dark'
            : 'mgv.store.default_logo'));
    }

    public static function contrastText(string $hex): string
    {
        $channels = array_map(static function (string $pair): float {
            $value = hexdec($pair) / 255;

            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));

        $luminance = (0.2126 * $channels[0]) + (0.7152 * $channels[1]) + (0.0722 * $channels[2]);

        return $luminance > 0.3 ? '#111111' : '#FFFFFF';
    }

    private static function isColor(string $value): bool
    {
        return preg_match('/^#[0-9A-Fa-f]{6}$/', $value) === 1;
    }

    private static function isSafeLink(string $link): bool
    {
        if ($link === '') {
            return true;
        }

        if (preg_match('/[\s\\\\]/', $link) === 1) {
            return false;
        }

        if (str_starts_with($link, '/')) {
            return ! str_starts_with($link, '//');
        }

        return filter_var($link, FILTER_VALIDATE_URL) !== false
            && in_array(strtolower((string) parse_url($link, PHP_URL_SCHEME)), ['http', 'https'], true);
    }

    private static function fontStack(string $font): string
    {
        $definition = self::FONTS[$font];
        $fallback = $definition['fallback'] === 'serif'
            ? "Georgia, 'Times New Roman', serif"
            : "ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif";

        return $definition['family'] === '' ? $fallback : "'{$definition['family']}', {$fallback}";
    }

    /**
     * @param  array<string, string>  $palette
     * @return array<string, string>
     */
    private static function palette(array $palette): array
    {
        return [
            '--color-sf-accent' => $palette['primary'],
            '--color-sf-on-accent' => self::contrastText($palette['primary']),
            '--color-sf-warm' => $palette['secondary'],
            '--color-sf-on-warm' => self::contrastText($palette['secondary']),
            '--color-sf-ink' => $palette['text'],
            '--color-sf-canvas' => $palette['background'],
            '--color-sf-panel' => $palette['surface'],
            '--color-sf-line' => $palette['border'],
            '--color-sf-header' => $palette['header_background'],
            '--color-sf-header-ink' => $palette['header_text'],
            '--color-sf-footer' => $palette['footer_background'],
            '--color-sf-footer-ink' => $palette['footer_text'],
        ];
    }

    /**
     * @param  array<string, string>  $declarations
     */
    private static function declarations(array $declarations): string
    {
        return implode('', array_map(
            static fn (string $name, string $value): string => "{$name}:{$value};",
            array_keys($declarations),
            $declarations,
        ));
    }

    /**
     * @return array{label: string, light: array<string, string>, dark: array<string, string>}
     */
    private static function preset(string $label, string $lightPrimary, string $lightSecondary, string $darkPrimary, string $darkSecondary): array
    {
        return [
            'label' => $label,
            'light' => [
                'primary' => $lightPrimary,
                'secondary' => $lightSecondary,
                'text' => '#111827',
                'background' => '#FFFFFF',
                'surface' => '#FFFFFF',
                'border' => '#E5E7EB',
                'header_background' => '#FFFFFF',
                'header_text' => '#111827',
                'footer_background' => '#F8F9FA',
                'footer_text' => '#374151',
            ],
            'dark' => [
                'primary' => $darkPrimary,
                'secondary' => $darkSecondary,
                'text' => '#E5E7EB',
                'background' => '#0B0F14',
                'surface' => '#121820',
                'border' => '#27303C',
                'header_background' => '#0B0F14',
                'header_text' => '#E5E7EB',
                'footer_background' => '#121820',
                'footer_text' => '#CBD5E1',
            ],
        ];
    }
}
