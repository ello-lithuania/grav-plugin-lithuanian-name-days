<?php

/**
 * @package    Lithuanian Name Days
 * @copyright  Copyright (C) 2026 Justas Arbatauskis
 * @license    MIT License; see LICENSE
 */

namespace Grav\Plugin\LithuanianNameDays;

/**
 * Reads the names from data/namedays.json. Does not depend on Grav.
 */
class NameDays
{
    /** Most days shown at once. */
    public const MAX_DAYS = 7;

    /** @var string */
    private $file;

    /** @var array<string, string[]>|null MM-DD => names */
    private $names;

    public function __construct(?string $file = null)
    {
        $this->file = $file ?? dirname(__DIR__) . '/data/namedays.json';
    }

    /**
     * @return array<int, array{date: \DateTimeImmutable, names: string[]}>
     */
    public function days(\DateTimeInterface $start, int $days = 1, int $limit = 0): array
    {
        $names = $this->load();
        $first = new \DateTimeImmutable($start->format('Y-m-d') . ' 12:00:00', $start->getTimezone());
        $out = [];

        for ($i = 0, $n = max(1, min(self::MAX_DAYS, $days)); $i < $n; $i++) {
            $date = $first->modify('+' . $i . ' day');
            $list = $names[$date->format('m-d')] ?? [];
            $out[] = ['date' => $date, 'names' => $limit > 0 ? array_slice($list, 0, $limit) : $list];
        }

        return $out;
    }

    /**
     * The days of a name, for example ['06-24'].
     *
     * @return string[]
     */
    public function datesOf(string $name): array
    {
        $name = mb_strtolower(trim($name), 'UTF-8');
        $out = [];

        foreach ($this->load() as $day => $list) {
            foreach ($list as $item) {
                if (mb_strtolower($item, 'UTF-8') === $name) {
                    $out[] = (string) $day;
                    break;
                }
            }
        }

        return $out;
    }

    /**
     * @return array<string, string[]>
     */
    private function load(): array
    {
        if ($this->names === null) {
            $json = is_file($this->file) ? file_get_contents($this->file) : false;
            $data = json_decode($json ?: '[]', true);
            $this->names = is_array($data) ? $data : [];
        }

        return $this->names;
    }
}
