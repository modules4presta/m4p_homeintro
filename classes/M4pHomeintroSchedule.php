<?php

/**
 * m4p_homeintro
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
 * Order cut-off and delivery day: an order placed by the cut-off of a delivery day arrives on the next one.
 */
class M4pHomeintroSchedule
{
    /** @var int */
    private $cutoffHour;

    /** @var int */
    private $cutoffMinute;

    /** @var int[] ISO weekdays */
    private $days;

    /**
     * @param string $cutoff "HH:MM"
     * @param int[] $days ISO weekdays with deliveries, 1 = Monday
     */
    public function __construct(string $cutoff, array $days)
    {
        [$hour, $minute] = array_map('intval', explode(':', $cutoff) + [1 => 0]);
        $this->cutoffHour = $hour;
        $this->cutoffMinute = $minute;
        $this->days = $days ?: [1, 2, 3, 4, 5];
    }

    /** The next cut-off still ahead: today's, or the one of the next working day. */
    public function deadline(DateTimeImmutable $now): DateTimeImmutable
    {
        $day = $now->setTime($this->cutoffHour, $this->cutoffMinute);
        for ($i = 0; $i < 14; ++$i) {
            if ($this->isWorkingDay($day) && $day > $now) {
                return $day;
            }
            $day = $day->modify('+1 day');
        }

        return $day;
    }

    /** The delivery day of an order placed by the given cut-off. */
    public function delivery(DateTimeImmutable $deadline): DateTimeImmutable
    {
        $day = $deadline->modify('+1 day');
        for ($i = 0; $i < 14 && !$this->isWorkingDay($day); ++$i) {
            $day = $day->modify('+1 day');
        }

        return $day;
    }

    /** @return array{hours: int, minutes: int} */
    public function timeLeft(DateTimeImmutable $now, DateTimeImmutable $deadline): array
    {
        $minutes = max(0, (int) ceil(($deadline->getTimestamp() - $now->getTimestamp()) / 60));

        return ['hours' => intdiv($minutes, 60), 'minutes' => $minutes % 60];
    }

    /** @return array<int, string> weekday names by ISO number */
    public static function dayNames(Module $module): array
    {
        return [
            1 => $module->getTranslator()->trans('Monday', [], 'Modules.M4phomeintro.Shop'),
            2 => $module->getTranslator()->trans('Tuesday', [], 'Modules.M4phomeintro.Shop'),
            3 => $module->getTranslator()->trans('Wednesday', [], 'Modules.M4phomeintro.Shop'),
            4 => $module->getTranslator()->trans('Thursday', [], 'Modules.M4phomeintro.Shop'),
            5 => $module->getTranslator()->trans('Friday', [], 'Modules.M4phomeintro.Shop'),
            6 => $module->getTranslator()->trans('Saturday', [], 'Modules.M4phomeintro.Shop'),
            7 => $module->getTranslator()->trans('Sunday', [], 'Modules.M4phomeintro.Shop'),
        ];
    }

    private function isWorkingDay(DateTimeImmutable $day): bool
    {
        return in_array((int) $day->format('N'), $this->days, true);
    }
}
