<?php

namespace GlpiPlugin\Loandashboard;

use Config;
use Session;

/**
 * Which group is the loan pool and which statuses mean available / on loan / damaged.
 * Stored in GLPI's configuration table (context plugin:loandashboard).
 */
class Settings
{
    public const CONTEXT = 'plugin:loandashboard';

    public const KEYS = ['groups', 'available', 'loaned', 'damaged', 'show_emails', 'home_profiles', 'home_position'];

    /** Where the Home page tab goes (value => label). */
    public const POSITIONS = [
        'first'     => 'First (before Dashboard)',
        'after:0'   => 'After Dashboard',
        'after:1'   => 'After Personal View',
        'after:3'   => 'After Global View',
        'last'      => 'Last (before All)',
    ];

    /** Lists of ids stored as JSON. */
    private const ID_LISTS = ['groups', 'available', 'loaned', 'damaged', 'home_profiles'];

    /** Name patterns used to guess the settings on first install. */
    private const GUESS = [
        'available' => ['it office', 'available', 'in stock', 'ready', 'spare'],
        'loaned'    => ['in school', 'on loan', 'loaned', 'loan', 'with student', 'in use', 'assigned'],
        'damaged'   => ['damag', 'broken', 'repair', 'faulty'],
    ];

    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            try {
                $raw = Config::getConfigurationValues(self::CONTEXT);
            } catch (\Throwable $e) {
                $raw = [];
            }
            $v = [];
            foreach (self::ID_LISTS as $k) {
                $ids = json_decode((string) ($raw[$k] ?? '[]'), true);
                $v[$k] = is_array($ids) ? array_values(array_unique(array_map('intval', $ids))) : [];
            }
            $v['show_emails'] = (string) ($raw['show_emails'] ?? '0') === '1';
            $pos = (string) ($raw['home_position'] ?? 'first');
            $v['home_position'] = isset(self::POSITIONS[$pos]) ? $pos : 'first';
            self::$cache = $v;
        }
        return self::$cache;
    }

    public static function ids(string $key): array
    {
        return self::all()[$key] ?? [];
    }

    public static function save(array $input): void
    {
        $values = [];
        foreach (self::ID_LISTS as $k) {
            $ids = $input[$k] ?? [];
            $ids = is_array($ids) ? $ids : [$ids];
            $values[$k] = json_encode(array_values(array_filter(array_unique(array_map('intval', $ids)))));
        }
        $values['show_emails'] = !empty($input['show_emails']) ? '1' : '0';
        $pos = (string) ($input['home_position'] ?? 'first');
        $values['home_position'] = isset(self::POSITIONS[$pos]) ? $pos : 'first';
        Config::setConfigurationValues(self::CONTEXT, $values);
        self::$cache = null;
    }

    public static function installDefaults(): void
    {
        global $DB;

        $current = Config::getConfigurationValues(self::CONTEXT);

        // 1.2.0: Home page tab - on first install / update only Super-Admin sees it
        if (!isset($current['home_profiles'])) {
            $profiles = [];
            foreach ($DB->request(['SELECT' => ['id', 'name'], 'FROM' => 'glpi_profiles']) as $p) {
                if (stripos(str_replace(['-', ' '], '', (string) $p['name']), 'superadmin') !== false) {
                    $profiles[] = (int) $p['id'];
                }
            }
            Config::setConfigurationValues(self::CONTEXT, ['home_profiles' => json_encode($profiles)]);
            self::$cache = null;
        }

        if (isset($current['loaned'])) {
            return; // already configured - keep the user's choice on updates
        }

        $groups = [];
        foreach ($DB->request(['SELECT' => ['id', 'name'], 'FROM' => 'glpi_groups']) as $g) {
            if (stripos((string) $g['name'], 'loan') !== false) {
                $groups[] = (int) $g['id'];
            }
        }

        $states = [];
        foreach ($DB->request(['SELECT' => ['id', 'name'], 'FROM' => 'glpi_states']) as $s) {
            $states[(int) $s['id']] = strtolower((string) $s['name']);
        }
        $picked = ['available' => [], 'loaned' => [], 'damaged' => []];
        foreach ($states as $id => $name) {
            foreach (['damaged', 'available', 'loaned'] as $kind) { // damaged first: "loan - damaged" is damaged
                foreach (self::GUESS[$kind] as $pattern) {
                    if (str_contains($name, $pattern)) {
                        $picked[$kind][] = $id;
                        continue 3;
                    }
                }
            }
        }

        Config::setConfigurationValues(self::CONTEXT, [
            'groups'      => json_encode($groups),
            'available'   => json_encode($picked['available']),
            'loaned'      => json_encode($picked['loaned']),
            'damaged'     => json_encode($picked['damaged']),
            'show_emails' => '0',
        ]);
        self::$cache = null;
    }

    public static function removeAll(): void
    {
        Config::deleteConfigurationValues(self::CONTEXT, self::KEYS);
    }

    /** Does the current user's active profile get the Loan Dashboard tab on the Home page? */
    public static function canSeeHomeTab(): bool
    {
        $profile = (int) ($_SESSION['glpiactiveprofile']['id'] ?? 0);
        return $profile > 0 && in_array($profile, self::ids('home_profiles'), true);
    }

    /** Dashboard page: users who can view computers, plus the profiles chosen for the Home tab. */
    public static function canViewDashboard(): bool
    {
        return Session::haveRight('computer', READ) || self::canSeeHomeTab();
    }

    public static function isConfigured(): bool
    {
        return self::ids('loaned') !== [] || self::ids('available') !== [];
    }
}
