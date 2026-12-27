<?php

/**
 * @package    Lithuanian Name Days
 * @copyright  Copyright (C) 2026 Justas Arbatauskis
 * @license    MIT License; see LICENSE
 */

namespace Grav\Plugin;

use Grav\Common\Plugin;
use Grav\Plugin\LithuanianNameDays\NameDays;
use RocketTheme\Toolbox\Event\Event;

require_once __DIR__ . '/classes/NameDays.php';

/**
 * Shows Lithuanian name days with lt_name_days() in Twig or the [lt-name-days] shortcode.
 *
 * Page content can stay in Grav's cache past midnight. The function and the shortcode therefore print only
 * a small marker with the settings, and the names are put in when the finished page is sent.
 */
class LithuanianNameDaysPlugin extends Plugin
{
    private const MARKER = '<div data-lt-name-days="(\d),(\d{1,2}),([01]),(en|lt)"></div>';

    /** @var NameDays|null */
    private $nameDays;

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'onPluginsInitialized' => ['onPluginsInitialized', 0],
            // Grav 2: allows the functions in page content when the Twig sandbox is on.
            'onBuildTwigSandboxPolicy' => ['onBuildTwigSandboxPolicy', 0],
        ];
    }

    public function onPluginsInitialized(): void
    {
        if ($this->isAdmin()) {
            return;
        }

        $this->enable([
            'onTwigInitialized' => ['onTwigInitialized', 0],
            // Fired only when the Shortcode Core plugin is installed.
            'onShortcodeHandlers' => ['onShortcodeHandlers', 0],
            'onOutputGenerated' => ['onOutputGenerated', 0],
        ]);
    }

    /**
     * The functions only read the names in this plugin, so content authors may use them.
     */
    public function onBuildTwigSandboxPolicy(Event $event): void
    {
        $functions = $event['functions'];
        array_push($functions, 'lt_name_days', 'lt_name_days_list', 'lt_name_day_dates');
        $event['functions'] = $functions;
    }

    public function onTwigInitialized(): void
    {
        $twig = $this->grav['twig']->twig();
        $twig->addFunction(new \Twig\TwigFunction('lt_name_days', [$this, 'marker'], ['is_safe' => ['html']]));
        $twig->addFunction(new \Twig\TwigFunction('lt_name_days_list', [$this, 'listDays']));
        $twig->addFunction(new \Twig\TwigFunction('lt_name_day_dates', [$this, 'datesOf']));
    }

    public function onShortcodeHandlers(): void
    {
        $this->grav['shortcode']->registerAllShortcodes(__DIR__ . '/shortcodes');
    }

    /**
     * The place for the list. Options: days, limit, show_date, language. The rest comes from the plugin settings.
     *
     * @param mixed $options
     */
    public function marker($options = []): string
    {
        $options = is_array($options) ? array_filter($options, 'is_scalar') : [];
        $options += (array) $this->config->get('plugins.lithuanian-name-days', []);

        return sprintf(
            '<div data-lt-name-days="%d,%d,%d,%s"></div>',
            max(1, min(NameDays::MAX_DAYS, (int) ($options['days'] ?? 1))),
            max(0, min(50, (int) ($options['limit'] ?? 0))),
            filter_var($options['show_date'] ?? true, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
            $this->labelLanguage((string) ($options['language'] ?? ''))
        );
    }

    /**
     * Names for own markup: [{date, names}, ...].
     *
     * @param mixed $days
     * @param mixed $limit
     * @return array<int, array{date: \DateTimeImmutable, names: string[]}>
     */
    public function listDays($days = 1, $limit = 0): array
    {
        return $this->nameDays()->days(
            new \DateTimeImmutable(),
            is_numeric($days) ? (int) $days : 1,
            is_numeric($limit) ? (int) $limit : 0
        );
    }

    /**
     * The days of a name as MM-DD.
     *
     * @param mixed $name
     * @return string[]
     */
    public function datesOf($name = ''): array
    {
        return is_scalar($name) ? $this->nameDays()->datesOf((string) $name) : [];
    }

    /**
     * Puts the names of the current day where the markers are.
     */
    public function onOutputGenerated(): void
    {
        $output = $this->grav->output;

        if (!is_string($output) || strpos($output, 'data-lt-name-days="') === false) {
            return;
        }

        // Markdown may wrap the marker in a paragraph, where a list is not allowed.
        $result = preg_replace_callback(
            '~<p>\s*' . self::MARKER . '\s*</p>|' . self::MARKER . '~',
            function (array $m): string {
                [$days, $limit, $showDate, $language] = array_slice($m, -4);

                return $this->html((int) $days, (int) $limit, $showDate === '1', $language);
            },
            $output
        );

        if (is_string($result)) {
            $this->grav->output = $result;
        }
    }

    private function html(int $days, int $limit, bool $showDate, string $language): string
    {
        $labels = ['TODAY', 'TOMORROW'];
        $html = '';

        foreach ($this->listDays($days, $limit) as $i => $day) {
            $date = $day['date'];
            $title = [];

            if (isset($labels[$i])) {
                $title[] = $this->escape($this->text($labels[$i], $language));
            }
            if ($showDate || !$title) {
                $text = str_replace('%d', $date->format('j'), $this->text('DATE_' . $date->format('n'), $language));
                $title[] = '<time datetime="' . $date->format('Y-m-d') . '">' . $this->escape($text) . '</time>';
            }

            $html .= '<dt>' . implode(', ', $title) . '</dt>'
                . '<dd lang="lt">' . $this->escape(implode(', ', $day['names'])) . '</dd>';
        }

        return '<dl class="lt-name-days">' . $html . '</dl>';
    }

    private function text(string $key, string $language): string
    {
        return (string) $this->grav['language']->translate('PLUGIN_LITHUANIAN_NAME_DAYS.' . $key, [$language]);
    }

    private function labelLanguage(string $wanted): string
    {
        if ($wanted === '') {
            $wanted = (string) ($this->grav['language']->getLanguage() ?: $this->config->get('site.default_lang', 'en'));
        }

        return strpos(strtolower($wanted), 'lt') === 0 ? 'lt' : 'en';
    }

    private function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }

    private function nameDays(): NameDays
    {
        return $this->nameDays ?? ($this->nameDays = new NameDays());
    }
}
