<?php

namespace App\Support;

class AcfLayout
{
    /**
     * Compute Bootstrap column classes for a sequential list of ACF fields/subfields.
     *
     * Rules (when no explicit wrapper.width is set):
     * - 3 consecutive image fields -> col-md-4 (33%)
     * - 2 or 4 consecutive image fields -> col-md-6 (50%)
     * - > 1 consecutive link fields -> col-md-6 (50%)
     * - Everything else -> col-md-12 (100%)
     */
    public static function colClasses(iterable $fields): array
    {
        $list = [];
        foreach ($fields as $f) {
            $list[] = $f;
        }

        $n = count($list);
        $classes = array_fill(0, $n, 'col-md-12');
        $i = 0;

        while ($i < $n) {
            $type = $list[$i]->type ?? 'text';
            $hasCustom = !empty($list[$i]->options['wrapper']['width']);

            if (!$hasCustom && in_array($type, ['image', 'link'], true)) {
                $j = $i;
                while ($j < $n && ($list[$j]->type ?? 'text') === $type && empty($list[$j]->options['wrapper']['width'])) {
                    $j++;
                }
                $runLen = $j - $i;

                $col = 'col-md-12';
                if ($type === 'image') {
                    if ($runLen === 3) {
                        $col = 'col-md-4';
                    } elseif ($runLen === 2 || $runLen === 4) {
                        $col = 'col-md-6';
                    }
                } elseif ($type === 'link' && $runLen > 1) {
                    $col = 'col-md-6';
                }

                for ($k = $i; $k < $j; $k++) {
                    $classes[$k] = $col;
                }
                $i = $j;
                continue;
            }

            $i++;
        }

        return $classes;
    }
}
