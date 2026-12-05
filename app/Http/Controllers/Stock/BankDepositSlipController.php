<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Models\BankDepositFile;
use Illuminate\Support\Facades\Storage;

/**
 * Streams an uploaded bank-deposit slip to logged-in users.
 */
class BankDepositSlipController extends Controller
{
    public function show($id)
    {
        $file = BankDepositFile::findOrFail($id);

        abort_unless(Storage::disk('public')->exists($file->file_path), 404);

        return Storage::disk('public')->response($file->file_path);
    }

    /**
     * Signed, no login: only photos, for the picture in a push message.
     * Android shows a push picture only if it is under 1 MB, and phone photos
     * of slips are often bigger, so this sends a smaller JPEG copy.
     */
    public function pushImage($id)
    {
        $file = BankDepositFile::findOrFail($id);
        abort_unless($file->isImage() && Storage::disk('public')->exists($file->file_path), 404);

        $small = $this->smallJpeg(Storage::disk('public')->path($file->file_path));
        if ($small === null) {
            return Storage::disk('public')->response($file->file_path);
        }

        return response($small, 200, [
            'Content-Type' => 'image/jpeg',
            'Content-Length' => strlen($small),
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    // Longest side at most 1000px, turned upright, JPEG ~75%. Null when GD is missing.
    protected function smallJpeg($path)
    {
        if (!function_exists('imagecreatefromstring')) {
            return null;
        }
        $img = @imagecreatefromstring((string) file_get_contents($path));
        if (!$img) {
            return null;
        }

        // Phone cameras save the photo sideways plus a "rotate" note (EXIF).
        $orientation = function_exists('exif_read_data') ? (@exif_read_data($path)['Orientation'] ?? 1) : 1;
        $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
        if ($angle) {
            $img = imagerotate($img, $angle, 0);
        }

        $w = imagesx($img);
        $h = imagesy($img);
        $scale = min(1, 1000 / max($w, $h));
        if ($scale < 1) {
            $img = imagescale($img, (int) round($w * $scale), (int) round($h * $scale));
        }

        // PNG transparency would turn black in a JPEG: put it on white.
        $out = imagecreatetruecolor(imagesx($img), imagesy($img));
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        imagecopy($out, $img, 0, 0, 0, 0, imagesx($img), imagesy($img));

        ob_start();
        imagejpeg($out, null, 75);

        return ob_get_clean();
    }
}
