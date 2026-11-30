<?php

namespace App\Support;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode as Generator;
use chillerlan\QRCode\QROptions;

/** QR codes of the student referral links, sized for printing. */
class QrCode
{
    /** PNG bytes: black on white, medium error correction so a scuffed card still scans. */
    public static function png(string $data, int $scale = 12): string
    {
        $options = new QROptions([
            'outputType' => QROutputInterface::GDIMAGE_PNG,
            'outputBase64' => false,
            'eccLevel' => EccLevel::M,
            'scale' => $scale,
            'quietzoneSize' => 2,
        ]);

        return (new Generator($options))->render($data);
    }
}
