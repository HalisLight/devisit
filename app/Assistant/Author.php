<?php
declare(strict_types=1);

namespace App\Assistant;

/**
 * The DeVisIT authors. Each has an own Telegram assistant (own bot, own interview, voice,
 * knowledge graph, radar), the Studio web app and an author page (/autoren/<slug>).
 *
 * Each bot's secrets use the author key as prefix: NHIEM_TELEGRAM_BOT_TOKEN, ... . Without
 * them the bot stays switched off (see Env::configured()); the website works regardless.
 *
 * The texts below are a starting point taken from the website. The interview in the bot or
 * the Studio refines positioning, style and topics; change these lines as the profile grows.
 */
final class Author
{
    private const AUTHORS = [
        'nhiem' => [
            'name' => 'Dr. Nhiem Lu',
            'first' => 'Nhiem',
            'slug' => 'nhiem-lu',
            'role' => 'Geschäftsführender Gesellschafter, DeVisIT',
            'photo' => '/assets/img/nhiem-lu.png',
            'linkedin' => '',
            'bio' => '<p>Dr. Nhiem Lu ist geschäftsführender Gesellschafter der DeVisIT Consulting &amp; Solutions GmbH in Dortmund. Mit über 15 Jahren Erfahrung in IT und Digitalisierung hat er Unternehmen in Deutschland und Australien durch die digitale Transformation begleitet.</p><p>Als promovierter Informatiker beschäftigt er sich seit jeher mit innovativen Softwarelösungen in ERP, E-Commerce und IoT – und bringt sie in die Praxis: von der Analyse über das Konzept bis zur Umsetzung, die im Alltag trägt.</p>',
            'context' => 'Managing partner of DeVisIT Consulting & Solutions GmbH in Dortmund (Germany). Holds a doctorate in computer science; more than 15 years in IT and digitalisation, guiding companies in Germany and Australia through digital transformation. Background in ERP, e-commerce and IoT software. DeVisIT advises holistically across six building blocks: strategy (digital strategy and roadmap, digital maturity check, idea factory/incubator, digital programmes), operations (KPIs and benchmarking, IoT, smart office, smart factory), organisation (agile organisation development, digital skills, digital labs, change management, GDPR), processes (process analysis and optimisation, process digitalisation, quality assurance, agile methods), people (leadership coaching, training, empowerment, programme and project management) and technology (IT architecture, agile software development, IoT, blockchain, business intelligence). Approach: analyse, design, implement; practical and cost-efficient, often by refining existing standard software instead of building from scratch. Images he uses: "Leuchttürme" (visible flagship projects) and "Speedboats" (small fast teams that try ideas and bring them into operation quickly); digitalisation "Baustein für Baustein".',
            'readers' => 'owners, managing directors and IT, operations and process leads of German small and mid-sized companies (Mittelstand), mainly in North Rhine-Westphalia, who want to digitalise step by step without losing control of cost and day-to-day operations',
            'depth' => 'digital strategy and maturity assessment, process optimisation and digitalisation, ERP and standard software, e-commerce, IoT and smart factory, business intelligence, agile methods, change management, GDPR',
            'radar' => 'digitalisation of the German Mittelstand, ERP and standard software trends, process automation and AI in mid-sized companies, IoT and Industrie 4.0, funding programmes for digitalisation in Germany and NRW, GDPR and EU digital regulation (AI Act, NIS2, Data Act) as far as it affects mid-sized companies, skills and change management',
            'factcheck' => 'German and EU regulation for companies (GDPR/DSGVO, AI Act, NIS2, Data Act), German and NRW funding programmes, ERP and software market claims, IoT/Industrie 4.0 standards',
            'sources' => [
                ['heise online', 'https://www.heise.de/rss/heise-atom.xml', 'rss', 'news'],
                ['t3n', 'https://t3n.de/rss.xml', 'rss', 'news'],
                ['Golem', 'https://rss.golem.de/rss.php?feed=RSS2.0', 'rss', 'news'],
                ['Hacker News: ERP & automation', 'ERP OR "process automation" OR "business process"', 'hn', 'forum'],
                ['Hacker News: AI in companies', '"AI agents" enterprise OR "small business" AI', 'hn', 'forum'],
            ],
        ],
    ];

    private static ?string $current = null;

    public static function keys(): array
    {
        return array_keys(self::AUTHORS);
    }

    public static function get(string $key): ?array
    {
        return isset(self::AUTHORS[$key]) ? ['key' => $key] + self::AUTHORS[$key] : null;
    }

    public static function bySlug(string $slug): ?array
    {
        foreach (self::keys() as $k) {
            if (self::AUTHORS[$k]['slug'] === $slug) {
                return self::get($k);
            }
        }
        return null;
    }

    /** Author of a post, from its display name. */
    public static function byName(?string $name): ?array
    {
        foreach (self::keys() as $k) {
            if ($name !== null && $name === self::AUTHORS[$k]['name']) {
                return self::get($k);
            }
        }
        return null;
    }

    public static function use(string $key): array
    {
        if (!isset(self::AUTHORS[$key])) {
            throw new \InvalidArgumentException("Unknown author {$key}");
        }
        self::$current = $key;
        return self::get($key);
    }

    public static function current(): array
    {
        if (self::$current === null) {
            throw new \RuntimeException('No author selected');
        }
        return self::get(self::$current);
    }

    public static function key(): string
    {
        return self::current()['key'];
    }

    public static function first(): string
    {
        return self::current()['first'];
    }

    /** Per-bot secret, e.g. secret('TELEGRAM_BOT_TOKEN') -> NHIEM_TELEGRAM_BOT_TOKEN. */
    public static function secret(string $name, ?string $key = null): string
    {
        return Env::secret(strtoupper($key ?? self::key()) . '_' . $name);
    }
}
