<?php
declare(strict_types=1);

namespace App\Blocks;

/**
 * Declares every allowed block type and the editable-safe fields it exposes to
 * the admin editor. This is the enforcement point for "controlled" editing:
 * the admin form only ever renders inputs for fields listed here, and the
 * renderer only ever reads these keys back out — there is no free-form HTML/CSS
 * field on any block type except the sanitized "richtext" field on the Rich Text
 * and Quote/Testimonial blocks (passed through App\Support\Sanitizer::richText).
 *
 * Field "type" values used by the admin form builder:
 *   text, textarea, richtext, image, url, select, checkbox, repeater, code
 *
 * Exception: the "HTML section" block (field type "code") stores trusted markup
 * as-is. It carries the hand-built DeVisIT design sections (puzzle hero, bento
 * grid, SVG illustrations) that the controlled blocks cannot express. Only
 * logged-in administrators can edit it.
 */
final class BlockRegistry
{
    public static function types(): array
    {
        return [
            'html_section' => [
                'label' => 'HTML section (design markup)',
                'fields' => [
                    'note' => ['type' => 'text', 'label' => 'Internal name (not shown on the site)'],
                    'html' => ['type' => 'code', 'label' => 'HTML'],
                ],
            ],
            'latest_posts' => [
                'label' => 'Latest news (3 newest articles + "show all" button)',
                'fields' => [
                    'heading' => ['type' => 'text', 'label' => 'Heading'],
                    'intro' => ['type' => 'textarea', 'label' => 'Intro text'],
                    'button_label' => ['type' => 'text', 'label' => 'Button label'],
                    'variant' => ['type' => 'select', 'label' => 'Background', 'options' => ['paper' => 'Light grey', 'white' => 'White']],
                ],
            ],
            'hero' => [
                'label' => 'Hero section',
                'fields' => [
                    'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow label'],
                    'heading' => ['type' => 'text', 'label' => 'Heading'],
                    'lead' => ['type' => 'textarea', 'label' => 'Lead paragraph'],
                    'image' => ['type' => 'image', 'label' => 'Hero image'],
                    'button_label' => ['type' => 'text', 'label' => 'Button label'],
                    'button_url' => ['type' => 'url', 'label' => 'Button link'],
                    'variant' => ['type' => 'select', 'label' => 'Background', 'options' => ['dark' => 'Dark (default)', 'page' => 'Page hero (gradient)']],
                ],
            ],
            'home_hero' => [
                'label' => 'Home hero (with metrics)',
                'fields' => [
                    'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow label'],
                    'heading' => ['type' => 'text', 'label' => 'Heading'],
                    'impact' => ['type' => 'text', 'label' => 'Secondary tagline'],
                    'lead' => ['type' => 'textarea', 'label' => 'Lead paragraph'],
                    'button_label' => ['type' => 'text', 'label' => 'Primary button label'],
                    'button_url' => ['type' => 'url', 'label' => 'Primary button link'],
                    'button2_label' => ['type' => 'text', 'label' => 'Secondary button label'],
                    'button2_url' => ['type' => 'url', 'label' => 'Secondary button link'],
                    'metrics' => ['type' => 'repeater', 'label' => 'Metrics', 'max' => 4, 'item' => [
                        'icon' => ['type' => 'image', 'label' => 'Icon'],
                        'label' => ['type' => 'text', 'label' => 'Label'],
                        'text' => ['type' => 'text', 'label' => 'Description'],
                    ]],
                ],
            ],
            'heading' => [
                'label' => 'Heading',
                'fields' => [
                    'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow label'],
                    'text' => ['type' => 'text', 'label' => 'Heading text'],
                    'intro' => ['type' => 'textarea', 'label' => 'Intro paragraph'],
                    'level' => ['type' => 'select', 'label' => 'Level', 'options' => ['h2' => 'H2', 'h3' => 'H3']],
                    'align' => ['type' => 'select', 'label' => 'Alignment', 'options' => ['left' => 'Left', 'center' => 'Center']],
                    'variant' => ['type' => 'select', 'label' => 'Background', 'options' => ['default' => 'Default', 'soft' => 'Soft', 'sand' => 'Sand', 'dark' => 'Dark']],
                ],
            ],
            'process_steps' => [
                'label' => 'Process steps',
                'fields' => [
                    'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow label'],
                    'heading' => ['type' => 'text', 'label' => 'Heading'],
                    'intro' => ['type' => 'textarea', 'label' => 'Intro paragraph'],
                    'variant' => ['type' => 'select', 'label' => 'Background', 'options' => ['default' => 'Default', 'soft' => 'Soft']],
                    'steps' => ['type' => 'repeater', 'label' => 'Steps', 'max' => 10, 'item' => [
                        'label' => ['type' => 'text', 'label' => 'Step label'],
                    ]],
                ],
            ],
            'richtext' => [
                'label' => 'Rich text',
                'fields' => [
                    'content' => ['type' => 'richtext', 'label' => 'Content'],
                ],
            ],
            'image' => [
                'label' => 'Image',
                'fields' => [
                    'image' => ['type' => 'image', 'label' => 'Image'],
                    'caption' => ['type' => 'text', 'label' => 'Caption'],
                    'size' => ['type' => 'select', 'label' => 'Width', 'options' => ['contained' => 'Contained', 'full' => 'Full width']],
                ],
            ],
            'image_text' => [
                'label' => 'Image with text',
                'fields' => [
                    'image' => ['type' => 'image', 'label' => 'Image'],
                    'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow label'],
                    'heading' => ['type' => 'text', 'label' => 'Heading'],
                    'heading_style' => ['type' => 'select', 'label' => 'Heading style', 'options' => ['default' => 'Default', 'accent' => 'Accent color (bio name)']],
                    'text' => ['type' => 'richtext', 'label' => 'Text'],
                    'pills' => ['type' => 'text', 'label' => 'Pills (comma-separated)'],
                    'image_position' => ['type' => 'select', 'label' => 'Image position', 'options' => ['left' => 'Left', 'right' => 'Right']],
                    'variant' => ['type' => 'select', 'label' => 'Background', 'options' => ['default' => 'Default', 'soft' => 'Soft', 'sand' => 'Sand']],
                ],
            ],
            'two_column' => [
                'label' => 'Two-column section',
                'fields' => [
                    'eyebrow_a' => ['type' => 'text', 'label' => 'Left column eyebrow (optional)'],
                    'heading_a' => ['type' => 'text', 'label' => 'Left column heading (optional)'],
                    'subtext_a' => ['type' => 'text', 'label' => 'Left column subtext (optional)'],
                    'column_a' => ['type' => 'richtext', 'label' => 'Left column text'],
                    'column_b' => ['type' => 'richtext', 'label' => 'Right column text'],
                    'pills_b' => ['type' => 'text', 'label' => 'Right column pills (comma-separated)'],
                    'button_label' => ['type' => 'text', 'label' => 'Right column button label (optional)'],
                    'button_url' => ['type' => 'url', 'label' => 'Right column button link'],
                    'button_style' => ['type' => 'select', 'label' => 'Button style', 'options' => ['default' => 'Default', 'gold' => 'Gold', 'ghost' => 'Ghost']],
                ],
            ],
            'three_column_cards' => [
                'label' => 'Three-column cards',
                'fields' => [
                    'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow label'],
                    'heading' => ['type' => 'text', 'label' => 'Section heading'],
                    'intro' => ['type' => 'textarea', 'label' => 'Section intro'],
                    'variant' => ['type' => 'select', 'label' => 'Background', 'options' => ['default' => 'Default', 'soft' => 'Soft', 'dark' => 'Dark']],
                    'cards' => ['type' => 'repeater', 'label' => 'Cards', 'max' => 9, 'item' => [
                        'pill' => ['type' => 'text', 'label' => 'Pill label'],
                        'title' => ['type' => 'text', 'label' => 'Title'],
                        'text' => ['type' => 'textarea', 'label' => 'Text'],
                    ]],
                ],
            ],
            'feature_grid' => [
                'label' => 'Feature grid',
                'fields' => [
                    'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow label'],
                    'heading' => ['type' => 'text', 'label' => 'Section heading'],
                    'intro' => ['type' => 'textarea', 'label' => 'Section intro'],
                    'align' => ['type' => 'select', 'label' => 'Heading alignment', 'options' => ['left' => 'Left', 'center' => 'Center']],
                    'columns' => ['type' => 'select', 'label' => 'Columns', 'options' => ['2' => '2', '3' => '3', '4' => '4']],
                    'items' => ['type' => 'repeater', 'label' => 'Features', 'max' => 8, 'item' => [
                        'title' => ['type' => 'text', 'label' => 'Title'],
                        'text' => ['type' => 'textarea', 'label' => 'Text'],
                        'icon' => ['type' => 'image', 'label' => 'Icon'],
                    ]],
                ],
            ],
            'quote' => [
                'label' => 'Quote',
                'fields' => [
                    'quote' => ['type' => 'textarea', 'label' => 'Quote text'],
                    'attribution' => ['type' => 'text', 'label' => 'Attribution'],
                ],
            ],
            'cta' => [
                'label' => 'Call-to-action section',
                'fields' => [
                    'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow label'],
                    'badge_image' => ['type' => 'image', 'label' => 'Badge image (optional)'],
                    'heading' => ['type' => 'text', 'label' => 'Heading'],
                    'text' => ['type' => 'textarea', 'label' => 'Supporting text'],
                    'button_label' => ['type' => 'text', 'label' => 'Button label'],
                    'button_url' => ['type' => 'url', 'label' => 'Button link'],
                    'variant' => ['type' => 'select', 'label' => 'Background', 'options' => ['dark' => 'Dark', 'sand' => 'Sand', 'soft' => 'Soft']],
                ],
            ],
            'button_group' => [
                'label' => 'Button group',
                'fields' => [
                    'buttons' => ['type' => 'repeater', 'label' => 'Buttons', 'max' => 4, 'item' => [
                        'label' => ['type' => 'text', 'label' => 'Label'],
                        'url' => ['type' => 'url', 'label' => 'Link'],
                        'style' => ['type' => 'select', 'label' => 'Style', 'options' => ['default' => 'Default', 'gold' => 'Gold', 'ghost' => 'Ghost']],
                    ]],
                    'align' => ['type' => 'select', 'label' => 'Alignment', 'options' => ['left' => 'Left', 'center' => 'Center']],
                ],
            ],
            'faq' => [
                'label' => 'FAQ section',
                'fields' => [
                    'heading' => ['type' => 'text', 'label' => 'Section heading'],
                    'items' => ['type' => 'repeater', 'label' => 'Questions', 'max' => 20, 'item' => [
                        'question' => ['type' => 'text', 'label' => 'Question'],
                        'answer' => ['type' => 'textarea', 'label' => 'Answer'],
                    ]],
                ],
            ],
            'statistics' => [
                'label' => 'Statistics section',
                'fields' => [
                    'items' => ['type' => 'repeater', 'label' => 'Stats', 'max' => 6, 'item' => [
                        'value' => ['type' => 'text', 'label' => 'Value (e.g. 20+)'],
                        'label' => ['type' => 'text', 'label' => 'Label'],
                    ]],
                ],
            ],
            'logo_grid' => [
                'label' => 'Logo grid',
                'fields' => [
                    'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow label'],
                    'heading' => ['type' => 'text', 'label' => 'Section heading'],
                    'intro' => ['type' => 'textarea', 'label' => 'Section intro'],
                    'variant' => ['type' => 'select', 'label' => 'Background', 'options' => ['soft' => 'Soft', 'dark' => 'Dark', 'default' => 'Default']],
                    'logos' => ['type' => 'repeater', 'label' => 'Logos', 'max' => 40, 'item' => [
                        'image' => ['type' => 'image', 'label' => 'Logo'],
                        'name' => ['type' => 'text', 'label' => 'Name (alt text)'],
                        'url' => ['type' => 'url', 'label' => 'Link (optional)'],
                    ]],
                ],
            ],
            'testimonial' => [
                'label' => 'Testimonial section',
                'fields' => [
                    'quote' => ['type' => 'textarea', 'label' => 'Testimonial text'],
                    'name' => ['type' => 'text', 'label' => 'Name'],
                    'role' => ['type' => 'text', 'label' => 'Role / company'],
                    'photo' => ['type' => 'image', 'label' => 'Photo'],
                ],
            ],
            'spacer' => [
                'label' => 'Spacer',
                'fields' => [
                    'height' => ['type' => 'select', 'label' => 'Height', 'options' => ['s' => 'Small', 'm' => 'Medium', 'l' => 'Large']],
                ],
            ],
            'divider' => [
                'label' => 'Divider',
                'fields' => [
                    'variant' => ['type' => 'select', 'label' => 'Style', 'options' => ['line' => 'Line', 'soft' => 'Soft']],
                ],
            ],
            'reusable' => [
                'label' => 'Custom reusable section',
                'fields' => [
                    'reusable_block_id' => ['type' => 'select', 'label' => 'Reusable section', 'options_source' => 'reusable_blocks'],
                ],
            ],
        ];
    }

    public static function fieldsFor(string $type): array
    {
        return self::types()[$type]['fields'] ?? [];
    }

    public static function labelFor(string $type): string
    {
        return self::types()[$type]['label'] ?? $type;
    }

    public static function exists(string $type): bool
    {
        return isset(self::types()[$type]);
    }
}
