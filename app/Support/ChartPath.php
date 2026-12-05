<?php

namespace App\Support;

/** Geometry for the small SVG charts of the admin dashboard. The numbers come from DashboardChartService. */
class ChartPath
{
    /**
     * A smooth line through all values that never rises above or falls below them.
     *
     * @param  list<int|float>  $values
     */
    public static function line(array $values, float $width, float $height, float $max, float $min = 0): string
    {
        $path = '';
        $step = $width / max(count($values) - 1, 1);
        $range = max($max - $min, 0.01);

        foreach (array_values($values) as $i => $value) {
            $x = round($i * $step, 2);
            $y = round($height - ($value - $min) / $range * $height, 2);
            $middle = round($x - $step / 2, 2);
            $path .= $i === 0 ? "M{$x} {$y}" : " C{$middle} {$before} {$middle} {$y} {$x} {$y}";
            $before = $y;
        }

        return $path;
    }

    /** The first round number at or above the highest value that divides into four whole steps. */
    public static function axisMax(int $highest): int
    {
        foreach ([4, 8, 12, 20, 40, 60, 80, 100] as $max) {
            if ($highest <= $max) {
                return $max;
            }
        }

        $unit = 10 ** (strlen((string) $highest) - 1);

        return (int) (ceil($highest / ($unit * 2)) * $unit * 2);
    }
}
