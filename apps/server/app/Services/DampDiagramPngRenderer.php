<?php

namespace App\Services;

use Illuminate\Support\Collection;

class DampDiagramPngRenderer
{
    /**
     * Render a vehicle elevation damp diagram as a base64 PNG data URI for reliable DomPDF embedding.
     */
    public static function renderDataUri(
        string $viewKey,
        string $viewTitle,
        bool $isCaravan,
        Collection $readings,
        Collection $icons
    ): ?string {
        if (!extension_loaded('gd')) {
            return null;
        }

        $scale = 2; // 2x resolution for crisp PDF output
        $w = 520 * $scale;
        $h = 220 * $scale;

        $img = imagecreatetruecolor($w, $h);
        if (!$img) {
            return null;
        }

        imagealphablending($img, true);
        imagesavealpha($img, true);

        $bg = imagecolorallocate($img, 248, 250, 252);       // #f8fafc
        $border = imagecolorallocate($img, 203, 213, 225); // #cbd5e1
        $stroke = imagecolorallocate($img, 15, 23, 42);    // #0f172a
        $white = imagecolorallocate($img, 255, 255, 255);
        $muted = imagecolorallocate($img, 100, 116, 139);  // #64748b
        $lightText = imagecolorallocate($img, 148, 163, 184); // #94a3b8

        imagefill($img, 0, 0, $bg);
        imagesetthickness($img, 2 * $scale);
        imagerectangle($img, 1, 1, $w - 2, $h - 2, $border);

        // Title
        imagestring($img, 4, 16 * $scale, 14 * $scale, strtoupper($viewTitle ?: $viewKey), $muted);

        $s = fn(float $v): int => (int) round($v * $scale);
        $view = strtolower($viewKey);

        imagesetthickness($img, (int) round(2.4 * $scale));

        if ($view === 'nearside') {
            imagestring($img, 3, $s(36), $s(34), 'NEARSIDE', $lightText);
            if ($isCaravan) {
                imagefilledrectangle($img, $s(70), $s(55), $s(450), $s(190), $white);
                imagerectangle($img, $s(70), $s(55), $s(450), $s(190), $stroke);
                imageline($img, $s(24), $s(172), $s(70), $s(172), $stroke);
                imagefilledellipse($img, $s(260), $s(190), $s(44), $s(44), $white);
                imageellipse($img, $s(260), $s(190), $s(44), $s(44), $stroke);
            } else {
                // Cab polygon
                $cabPts = [
                    $s(140), $s(70),
                    $s(108), $s(70),
                    $s(72), $s(118),
                    $s(44), $s(135),
                    $s(44), $s(178),
                    $s(140), $s(178),
                ];
                imagefilledpolygon($img, $cabPts, $white);
                imagepolygon($img, $cabPts, $stroke);
                // Habitation body
                imagefilledrectangle($img, $s(140), $s(78), $s(450), $s(178), $white);
                imagerectangle($img, $s(140), $s(78), $s(450), $s(178), $stroke);
                // Wheels
                imagefilledellipse($img, $s(92), $s(186), $s(44), $s(44), $white);
                imageellipse($img, $s(92), $s(186), $s(44), $s(44), $stroke);
                imagefilledellipse($img, $s(395), $s(186), $s(44), $s(44), $white);
                imageellipse($img, $s(395), $s(186), $s(44), $s(44), $stroke);
            }
        } elseif ($view === 'offside') {
            imagestring($img, 3, $s(36), $s(34), 'OFFSIDE', $lightText);
            if ($isCaravan) {
                imagefilledrectangle($img, $s(70), $s(55), $s(450), $s(190), $white);
                imagerectangle($img, $s(70), $s(55), $s(450), $s(190), $stroke);
                imageline($img, $s(450), $s(172), $s(496), $s(172), $stroke);
                imagefilledellipse($img, $s(260), $s(190), $s(44), $s(44), $white);
                imageellipse($img, $s(260), $s(190), $s(44), $s(44), $stroke);
            } else {
                // Habitation body
                imagefilledrectangle($img, $s(70), $s(78), $s(380), $s(178), $white);
                imagerectangle($img, $s(70), $s(78), $s(380), $s(178), $stroke);
                // Cab polygon
                $cabPts = [
                    $s(380), $s(70),
                    $s(412), $s(70),
                    $s(448), $s(118),
                    $s(476), $s(135),
                    $s(476), $s(178),
                    $s(380), $s(178),
                ];
                imagefilledpolygon($img, $cabPts, $white);
                imagepolygon($img, $cabPts, $stroke);
                // Wheels
                imagefilledellipse($img, $s(125), $s(186), $s(44), $s(44), $white);
                imageellipse($img, $s(125), $s(186), $s(44), $s(44), $stroke);
                imagefilledellipse($img, $s(428), $s(186), $s(44), $s(44), $white);
                imageellipse($img, $s(428), $s(186), $s(44), $s(44), $stroke);
            }
        } elseif ($view === 'front' || $view === 'rear') {
            imagefilledrectangle($img, $s(160), $s(45), $s(360), $s(200), $white);
            imagerectangle($img, $s(160), $s(45), $s(360), $s(200), $stroke);
            if ($view === 'front') {
                imagerectangle($img, $s(180), $s(65), $s(340), $s(125), $stroke);
            } else {
                imageline($img, $s(160), $s(78), $s(360), $s(78), $stroke);
            }
            imagefilledrectangle($img, $s(172), $s(200), $s(200), $s(215), $stroke);
            imagefilledrectangle($img, $s(320), $s(200), $s(348), $s(215), $stroke);
            imagefilledellipse($img, $s(188), $s(155), $s(20), $s(20), $white);
            imageellipse($img, $s(188), $s(155), $s(20), $s(20), $stroke);
            imagefilledellipse($img, $s(332), $s(155), $s(20), $s(20), $white);
            imageellipse($img, $s(332), $s(155), $s(20), $s(20), $stroke);
            imagestring($img, 4, $s(100), $s(118), $view === 'front' ? 'O/S' : 'N/S', $lightText);
            imagestring($img, 4, $s(400), $s(118), $view === 'front' ? 'N/S' : 'O/S', $lightText);
        } elseif ($view === 'ceiling' || $view === 'floor') {
            imagefilledrectangle($img, $s(70), $s(50), $s(450), $s(200), $white);
            imagerectangle($img, $s(70), $s(50), $s(450), $s(200), $stroke);
            if ($view === 'floor') {
                imageline($img, $s(70), $s(95), $s(450), $s(95), $lightText);
                imageline($img, $s(70), $s(155), $s(450), $s(155), $lightText);
            }
            if ($isCaravan) {
                imagefilledrectangle($img, $s(42), $s(105), $s(70), $s(145), $white);
                imagerectangle($img, $s(42), $s(105), $s(70), $s(145), $stroke);
                imagestring($img, 3, $s(24), $s(155), 'Hitch', $lightText);
            }
        }

        // Placed Icons
        foreach ($icons as $icon) {
            $ix = $s(($icon->x ?? 0.5) * 520);
            $iy = $s(($icon->y ?? 0.5) * 220);
            $label = strtoupper(substr((string) ($icon->type ?? 'M'), 0, 1));
            imagefilledrectangle($img, $ix - $s(10), $iy - $s(10), $ix + $s(10), $iy + $s(10), $stroke);
            imagerectangle($img, $ix - $s(10), $iy - $s(10), $ix + $s(10), $iy + $s(10), $white);
            imagestring($img, 3, $ix - 4, $iy - 7, $label, $white);
        }

        // Moisture Readings Pins
        foreach ($readings as $r) {
            $rx = $s(($r->x ?? ($r->x_percent ? $r->x_percent / 100 : 0.5)) * 520);
            $ry = $s(($r->y ?? ($r->y_percent ? $r->y_percent / 100 : 0.5)) * 220);
            $val = (int) ($r->value ?? 0);

            if ($val > 30) {
                $pinColor = imagecolorallocate($img, 220, 38, 38);   // #dc2626
            } elseif ($val > 20) {
                $pinColor = imagecolorallocate($img, 234, 88, 12);   // #ea580c
            } elseif ($val > 15) {
                $pinColor = imagecolorallocate($img, 202, 138, 4);   // #ca8a04
            } else {
                $pinColor = imagecolorallocate($img, 22, 163, 74);   // #16a34a
            }

            $pw = $s(30);
            $ph = $s(20);
            imagefilledellipse($img, $rx, $ry, $pw, $ph, $pinColor);
            imageellipse($img, $rx, $ry, $pw, $ph, $white);
            $txt = $val . '%';
            $tw = strlen($txt) * imagefontwidth(3);
            imagestring($img, 3, (int) ($rx - $tw / 2), (int) ($ry - imagefontheight(3) / 2), $txt, $white);
        }

        ob_start();
        imagepng($img);
        $pngData = ob_get_clean();
        imagedestroy($img);

        if (!$pngData) {
            return null;
        }

        return 'data:image/png;base64,' . base64_encode($pngData);
    }
}
