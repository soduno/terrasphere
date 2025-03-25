<?php

declare(strict_types=1);

namespace TerraSphere\Core\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use TerraSphere\Core\Localization\LocalizationManager;
use TerraSphere\Core\Models\FieldSet;
use TerraSphere\Core\Models\Menu;
use TerraSphere\Core\Models\MenuItem;
use TerraSphere\Core\Models\Page;

/**
 * Seeds local test content: field sets, pages (WYSIWYG and custom fields), menus
 * and Danish/German page translations (run LocalLanguageSeeder first to add the languages).
 *
 * Idempotent: records are matched by slug and replaced on every run.
 */
final class LocalContentSeeder extends Seeder
{
    private const DEFAULT_PROPERTIES = [
        'padding' => '0',
        'paddingLinked' => true,
        'margin' => '0',
        'marginLinked' => true,
        'backgroundColor' => 'transparent',
        'float' => 'none',
        'textAlign' => 'left',
        'contentAlign' => 'left',
        'verticalAlign' => 'top',
        'fontSize' => '16',
        'color' => '#000000',
        'borderRadius' => '0',
    ];

    public function run(LocalizationManager $localization): void
    {
        // A demo installation restores this content on every demo reset.
        if (! app()->environment(['local', 'development', 'testing']) && ! config('terrasphere.demo.enabled')) {
            throw new RuntimeException('The local content seeder cannot run in this environment.');
        }

        DB::transaction(function () use ($localization): void {
            $fieldSets = $this->seedFieldSets();
            $pages = $this->seedPages($fieldSets);
            $this->seedTranslations($localization, $pages);
            $this->seedMenus($pages);
        });
    }

    /**
     * Adds Danish and German translations to some pages. Locales that are not
     * configured as languages are skipped.
     *
     * @param array<string, Page> $pages
     */
    private function seedTranslations(LocalizationManager $localization, array $pages): void
    {
        $available = array_column($localization->languages(), 'locale');

        $wysiwyg = [
            'da' => [
                'home' => ['Forside', $this->homeElements(
                    'Velkommen til TerraSphere',
                    'Et fleksibelt CMS til moderne hjemmesider.',
                    [
                        ['Hurtig', 'Siderne indlæses hurtigt og er nemme at redigere.'],
                        ['Fleksibel', 'Byg sider med blokke eller brugerdefinerede felter.'],
                        ['Flersproget', 'Oversæt indhold til flere sprog.'],
                    ],
                )],
                'about' => ['Om os', [
                    $this->element('heading', 'Om os', ['fontSize' => '36']),
                    $this->element('wysiwyg', '<p>Vi er et lille team, der bygger <strong>TerraSphere</strong>.</p><p>Grundlagt i 2026 i Danmark.</p>'),
                ]],
                'contact' => ['Kontakt', [
                    $this->element('heading', 'Kontakt', ['fontSize' => '36']),
                    $this->element('wysiwyg', '<p>E-mail: hello@example.com<br>Telefon: +45 12 34 56 78</p>'),
                    $this->element('calendar', null, ['contentAlign' => 'center']),
                ]],
            ],
            'de' => [
                'home' => ['Startseite', $this->homeElements(
                    'Willkommen bei TerraSphere',
                    'Ein flexibles CMS für moderne Websites.',
                    [
                        ['Schnell', 'Seiten laden schnell und sind leicht zu bearbeiten.'],
                        ['Flexibel', 'Erstellen Sie Seiten mit Blöcken oder benutzerdefinierten Feldern.'],
                        ['Mehrsprachig', 'Übersetzen Sie Inhalte in mehrere Sprachen.'],
                    ],
                )],
                'services' => ['Leistungen', [
                    $this->element('heading', 'Unsere Leistungen', ['fontSize' => '36']),
                    $this->grid([
                        [$this->element('heading', 'Webentwicklung', ['fontSize' => '22']), $this->element('wysiwyg', '<ul><li>Websites</li><li>Onlineshops</li><li>Integrationen</li></ul>')],
                        [$this->element('heading', 'Design', ['fontSize' => '22']), $this->element('wysiwyg', '<ul><li>UI/UX</li><li>Branding</li><li>Prototyping</li></ul>')],
                    ]),
                ]],
            ],
        ];

        // Only translatable fields are stored per locale.
        $fieldValues = [
            'da' => [
                'team-anna-jensen' => ['Anna Jensen', [
                    'job_title' => 'Ledende udvikler',
                    'bio' => 'Anna har arbejdet med webudvikling i 10 år.',
                ]],
                'product-sphere-pro' => ['Sphere Pro', [
                    'product_name' => 'Sphere Pro',
                    'description' => 'Vores mest populære plan til virksomheder i vækst.',
                    'features' => [
                        ['feature_title' => 'Ubegrænsede sider', 'feature_text' => 'Opret så mange sider, du har brug for.'],
                        ['feature_title' => 'Prioriteret support', 'feature_text' => 'Få hjælp inden for 24 timer.'],
                    ],
                ]],
            ],
            'de' => [
                'team-anna-jensen' => ['Anna Jensen', [
                    'job_title' => 'Leitende Entwicklerin',
                    'bio' => 'Anna arbeitet seit 10 Jahren in der Webentwicklung.',
                ]],
                'event-launch-party' => ['Launch-Party', [
                    'venue' => 'Kopenhagen',
                    'summary' => 'Feiern Sie den Start von TerraSphere 1.0.',
                    'program' => [
                        ['time' => '17:00', 'activity' => 'Einlass'],
                        ['time' => '18:00', 'activity' => 'Keynote'],
                        ['time' => '19:30', 'activity' => 'Abendessen'],
                    ],
                ]],
            ],
        ];

        foreach ($wysiwyg as $locale => $translations) {
            if (! in_array($locale, $available, true)) {
                continue;
            }

            foreach ($translations as $slug => [$title, $elements]) {
                $page = $pages[$slug];
                $localization->putValues('page', $page->id, $locale, 'page', ['title' => $title]);
                $localization->putValues('page', $page->id, $locale, 'wysiwyg', ['elements' => $elements]);
                $localization->putValues('page', $page->id, $locale, 'seo', [
                    'meta_title' => $title.' | TerraSphere',
                    'meta_description' => $title,
                ]);
            }
        }

        foreach ($fieldValues as $locale => $translations) {
            if (! in_array($locale, $available, true)) {
                continue;
            }

            foreach ($translations as $slug => [$title, $values]) {
                $page = $pages[$slug];
                $localization->putValues('page', $page->id, $locale, 'page', ['title' => $title]);
                $localization->putValues('page', $page->id, $locale, 'field_values', $values);
            }
        }
    }

    /**
     * @param list<array{0: string, 1: string}> $features
     * @return list<array<string, mixed>>
     */
    private function homeElements(string $heading, string $intro, array $features): array
    {
        return [
            $this->element('heading', $heading, ['fontSize' => '40', 'textAlign' => 'center']),
            $this->element('text', $intro, ['textAlign' => 'center']),
            $this->grid(array_map(
                fn (array $feature): array => [
                    $this->element('heading', $feature[0], ['fontSize' => '24']),
                    $this->element('text', $feature[1]),
                ],
                $features,
            )),
        ];
    }

    /**
     * @return array<string, FieldSet>
     */
    private function seedFieldSets(): array
    {
        $definitions = [
            'team-member' => [
                'name' => 'Team Member',
                'description' => 'Profile page for an employee.',
                'field_schema' => [
                    $this->row('2', [
                        $this->field('full_name', 'Full name', 'text', required: true, translatable: false),
                        $this->field('job_title', 'Job title', 'text'),
                    ]),
                    $this->row('1', [
                        $this->field('bio', 'Biography', 'textarea'),
                    ]),
                    $this->row('2', [
                        $this->field('portrait', 'Portrait', 'image', translatable: false),
                        $this->field('department', 'Department', 'radio', options: ['Development', 'Design', 'Sales', 'Support']),
                    ]),
                ],
            ],
            'product' => [
                'name' => 'Product',
                'description' => 'Product page with gallery and features.',
                'field_schema' => [
                    $this->row('2', [
                        $this->field('product_name', 'Product name', 'text', required: true),
                        $this->field('price', 'Price', 'text', translatable: false),
                    ]),
                    $this->row('1', [
                        $this->field('description', 'Description', 'textarea'),
                        $this->field('gallery', 'Gallery', 'image-gallery', translatable: false),
                    ]),
                    $this->row('1', [
                        $this->field('categories', 'Categories', 'checkbox', options: ['Hardware', 'Software', 'Service', 'Subscription']),
                        $this->field('features', 'Features', 'repeater', repeaterFields: [
                            $this->field('feature_title', 'Title', 'text'),
                            $this->field('feature_text', 'Text', 'textarea'),
                        ]),
                    ]),
                ],
            ],
            'event' => [
                'name' => 'Event',
                'description' => 'Event with date, venue and program.',
                'field_schema' => [
                    $this->row('2', [
                        $this->field('event_date', 'Date', 'text', required: true, translatable: false),
                        $this->field('venue', 'Venue', 'text'),
                    ]),
                    $this->row('1', [
                        $this->field('summary', 'Summary', 'textarea'),
                        $this->field('program', 'Program', 'repeater', repeaterFields: [
                            $this->field('time', 'Time', 'text'),
                            $this->field('activity', 'Activity', 'text'),
                        ]),
                    ]),
                ],
            ],
        ];

        $fieldSets = [];

        foreach ($definitions as $slug => $attributes) {
            $fieldSets[$slug] = FieldSet::query()->updateOrCreate(['slug' => $slug], $attributes);
        }

        return $fieldSets;
    }

    /**
     * @param array<string, FieldSet> $fieldSets
     * @return array<string, Page>
     */
    private function seedPages(array $fieldSets): array
    {
        $pages = [];

        $wysiwygPages = [
            'home' => ['Home', 'published', $this->homeElements(
                'Welcome to TerraSphere',
                'A flexible CMS for modern websites.',
                [
                    ['Fast', 'Pages load quickly and are easy to edit.'],
                    ['Flexible', 'Build pages with blocks or custom fields.'],
                    ['Multilingual', 'Translate content into multiple languages.'],
                ],
            )],
            'about' => ['About Us', 'published', [
                $this->element('heading', 'About Us', ['fontSize' => '36']),
                $this->element('wysiwyg', '<p>We are a small team building <strong>TerraSphere</strong>.</p><p>Founded in 2026 in Denmark.</p>'),
                $this->element('image', null, [
                    'imageUrl' => 'https://picsum.photos/seed/terrasphere-about/1200/600',
                    'imageWidth' => '80%',
                    'imageHeight' => 'auto',
                    'imageAlign' => 'center',
                    'contentAlign' => 'center',
                ]),
            ]],
            'services' => ['Services', 'published', [
                $this->element('heading', 'Our Services', ['fontSize' => '36']),
                $this->grid([
                    [$this->element('heading', 'Web Development', ['fontSize' => '22']), $this->element('wysiwyg', '<ul><li>Websites</li><li>Web shops</li><li>Integrations</li></ul>')],
                    [$this->element('heading', 'Design', ['fontSize' => '22']), $this->element('wysiwyg', '<ul><li>UI/UX</li><li>Branding</li><li>Prototyping</li></ul>')],
                ]),
            ]],
            'contact' => ['Contact', 'published', [
                $this->element('heading', 'Contact', ['fontSize' => '36']),
                $this->element('wysiwyg', '<p>Email: hello@example.com<br>Phone: +45 12 34 56 78</p>'),
                $this->element('calendar', null, ['contentAlign' => 'center']),
            ]],
            'blog' => ['Blog', 'published', [
                $this->element('heading', 'Blog', ['fontSize' => '36']),
                $this->element('text', 'News and articles coming soon.'),
            ]],
            'privacy-policy' => ['Privacy Policy', 'published', [
                $this->element('heading', 'Privacy Policy', ['fontSize' => '32']),
                $this->element('wysiwyg', '<p>This is test content for the privacy policy.</p><h2>Cookies</h2><p>We use necessary cookies only.</p>'),
            ]],
            'coming-soon' => ['Coming Soon', 'draft', [
                $this->element('heading', 'Something new is coming', ['fontSize' => '36', 'textAlign' => 'center']),
            ]],
            'old-campaign' => ['Old Campaign', 'archived', [
                $this->element('heading', 'Summer Campaign 2025', ['fontSize' => '36']),
                $this->element('text', 'This campaign has ended.'),
            ]],
        ];

        foreach ($wysiwygPages as $slug => [$title, $status, $elements]) {
            $pages[$slug] = $this->upsertPage($slug, [
                'title' => $title,
                'content_type' => 'wysiwyg',
                'status' => $status,
                'draft_elements' => $elements,
                'published_elements' => $status === 'published' ? $elements : null,
                'field_schema' => null,
                'draft_field_values' => null,
                'published_field_values' => null,
                'meta_title' => $title.' | TerraSphere',
                'meta_description' => 'Test page: '.$title.'.',
            ]);
        }

        $customFieldPages = [
            'team-anna-jensen' => ['Anna Jensen', 'team-member', 'published', [
                'full_name' => 'Anna Jensen',
                'job_title' => 'Lead Developer',
                'bio' => 'Anna has worked with web development for 10 years.',
                'portrait' => 'https://picsum.photos/seed/anna/400/400',
                'department' => 'Development',
            ]],
            'team-lars-nielsen' => ['Lars Nielsen', 'team-member', 'draft', [
                'full_name' => 'Lars Nielsen',
                'job_title' => 'Designer',
                'bio' => 'Lars designs user interfaces.',
                'portrait' => '',
                'department' => 'Design',
            ]],
            'product-sphere-pro' => ['Sphere Pro', 'product', 'published', [
                'product_name' => 'Sphere Pro',
                'price' => '1.499 kr.',
                'description' => 'Our most popular plan for growing businesses.',
                'gallery' => [
                    'https://picsum.photos/seed/sphere1/800/600',
                    'https://picsum.photos/seed/sphere2/800/600',
                ],
                'categories' => ['Software', 'Subscription'],
                'features' => [
                    ['feature_title' => 'Unlimited pages', 'feature_text' => 'Create as many pages as you need.'],
                    ['feature_title' => 'Priority support', 'feature_text' => 'Get help within 24 hours.'],
                ],
            ]],
            'event-launch-party' => ['Launch Party', 'event', 'published', [
                'event_date' => '2027-01-15',
                'venue' => 'Copenhagen',
                'summary' => 'Celebrate the launch of TerraSphere 1.0.',
                'program' => [
                    ['time' => '17:00', 'activity' => 'Doors open'],
                    ['time' => '18:00', 'activity' => 'Keynote'],
                    ['time' => '19:30', 'activity' => 'Dinner'],
                ],
            ]],
        ];

        foreach ($customFieldPages as $slug => [$title, $fieldSetSlug, $status, $values]) {
            $pages[$slug] = $this->upsertPage($slug, [
                'title' => $title,
                'content_type' => 'custom_fields',
                'status' => $status,
                'draft_elements' => [],
                'published_elements' => null,
                'field_schema' => $fieldSets[$fieldSetSlug]->field_schema,
                'draft_field_values' => $values,
                'published_field_values' => $status === 'published' ? $values : null,
            ]);
        }

        return $pages;
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function upsertPage(string $slug, array $attributes): Page
    {
        $page = Page::query()->firstOrNew(['slug' => $slug]);
        $page->fill([
            ...$attributes,
            'published_at' => $attributes['status'] === 'published'
                ? ($page->published_at ?? now())
                : null,
        ]);
        $page->save();

        return $page;
    }

    /**
     * @param array<string, Page> $pages
     */
    private function seedMenus(array $pages): void
    {
        $main = $this->resetMenu('main-menu', 'Main Menu', 'header');
        $this->pageItem($main, $pages['home'], 0);
        $about = $this->pageItem($main, $pages['about'], 1);
        $this->pageItem($main, $pages['team-anna-jensen'], 0, $about, 'Our Team');
        $this->customItem($main, 'Careers', '/about#careers', 1, $about);
        $services = $this->pageItem($main, $pages['services'], 2);
        $this->pageItem($main, $pages['product-sphere-pro'], 0, $services);
        $this->pageItem($main, $pages['event-launch-party'], 1, $services, 'Events');
        $this->pageItem($main, $pages['blog'], 3);
        $this->pageItem($main, $pages['contact'], 4, cssClasses: 'button button-primary');

        $footer = $this->resetMenu('footer-menu', 'Footer Menu', 'footer');
        $this->pageItem($footer, $pages['privacy-policy'], 0);
        $this->pageItem($footer, $pages['contact'], 1);
        $this->customItem($footer, 'Sitemap', '/sitemap.xml', 2);

        $social = $this->resetMenu('social-links', 'Social Links', 'footer-social');
        $this->customItem($social, 'LinkedIn', 'https://www.linkedin.com', 0, target: '_blank');
        $this->customItem($social, 'Instagram', 'https://www.instagram.com', 1, target: '_blank');
        $this->customItem($social, 'GitHub', 'https://github.com', 2, target: '_blank');
    }

    private function resetMenu(string $slug, string $name, string $location): Menu
    {
        $menu = Menu::query()->updateOrCreate(
            ['slug' => $slug],
            ['name' => $name, 'location' => $location],
        );
        // Delete children before parents: an ordered delete combined with the
        // self-referencing cascade leaves rows behind in MySQL.
        MenuItem::query()->where('menu_id', $menu->getKey())->whereNotNull('parent_id')->delete();
        MenuItem::query()->where('menu_id', $menu->getKey())->delete();

        return $menu;
    }

    private function pageItem(
        Menu $menu,
        Page $page,
        int $order,
        ?MenuItem $parent = null,
        ?string $label = null,
        ?string $cssClasses = null,
    ): MenuItem {
        return MenuItem::query()->create([
            'menu_id' => $menu->getKey(),
            'parent_id' => $parent?->getKey(),
            'type' => 'page',
            'page_id' => $page->getKey(),
            'url' => null,
            'label' => $label ?? $page->title,
            'css_classes' => $cssClasses,
            'target' => '_self',
            'order' => $order,
        ]);
    }

    private function customItem(
        Menu $menu,
        string $label,
        string $url,
        int $order,
        ?MenuItem $parent = null,
        string $target = '_self',
    ): MenuItem {
        return MenuItem::query()->create([
            'menu_id' => $menu->getKey(),
            'parent_id' => $parent?->getKey(),
            'type' => 'custom',
            'page_id' => null,
            'url' => $url,
            'label' => $label,
            'target' => $target,
            'order' => $order,
        ]);
    }

    /**
     * @param list<array<string, mixed>> $fields
     * @return array<string, mixed>
     */
    private function row(string $columns, array $fields): array
    {
        return [
            'id' => 'row-'.Str::uuid()->toString(),
            'columns' => $columns,
            'fields' => $fields,
        ];
    }

    /**
     * @param list<string>|null $options
     * @param list<array<string, mixed>>|null $repeaterFields
     * @return array<string, mixed>
     */
    private function field(
        string $name,
        string $label,
        string $type,
        bool $required = false,
        bool $translatable = true,
        ?array $options = null,
        ?array $repeaterFields = null,
    ): array {
        return array_filter([
            'id' => 'field-'.Str::uuid()->toString(),
            'name' => $name,
            'label' => $label,
            'type' => $type,
            'required' => $required,
            'translatable' => $translatable,
            'options' => $options,
            'repeaterFields' => $repeaterFields,
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    private function element(string $type, ?string $content = null, array $properties = []): array
    {
        return array_filter([
            'id' => 'element-'.Str::uuid()->toString(),
            'type' => $type,
            'content' => $content,
            'properties' => [...self::DEFAULT_PROPERTIES, ...$properties],
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * @param list<list<array<string, mixed>>> $columns
     * @return array<string, mixed>
     */
    private function grid(array $columns): array
    {
        $children = [];

        foreach ($columns as $columnIndex => $elements) {
            foreach ($elements as $element) {
                $children[] = [...$element, 'columnIndex' => $columnIndex];
            }
        }

        return [
            ...$this->element('grid', null, [
                'columnCount' => count($columns),
                'columnProperties' => array_fill(0, count($columns), [
                    'gap' => '8',
                    'padding' => '12',
                    'paddingLinked' => true,
                    'margin' => '0',
                    'marginLinked' => true,
                    'verticalAlign' => 'top',
                ]),
            ]),
            'children' => $children,
        ];
    }
}
