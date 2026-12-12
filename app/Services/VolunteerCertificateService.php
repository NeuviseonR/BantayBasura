<?php

namespace App\Services;

use App\Models\User;
use App\Models\VolunteerCertificate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class VolunteerCertificateService
{
    public static function tierFor(int $points): string
    {
        return $points >= 100 ? 'Community Champion' : ($points >= 60 ? 'Dedicated Volunteer' : ($points >= 30 ? 'Active Volunteer' : 'New Volunteer'));
    }

    public function awardIfNew(User $user): void
    {
        if ((int) $user->volunteer_points <= 0) {
            return;
        }

        try {
            $tier = self::tierFor((int) $user->volunteer_points);
            $certificate = VolunteerCertificate::firstOrCreate(
                ['user_id' => $user->id, 'tier' => $tier],
                ['points_at_award' => max(0, (int) $user->volunteer_points), 'awarded_at' => now()]
            );

            if (!$certificate->wasRecentlyCreated && $certificate->email_sent_at) {
                return;
            }

            $path = $this->writePdf($user, $certificate);
            Mail::raw(
                "Hello {$user->name},\n\nCongratulations on reaching the {$certificate->tier} tier in Bantay Basura. Your certificate is attached as a PDF for printing.\n\nThank you for serving your community.\n\nBantay Basura",
                function ($message) use ($user, $certificate, $path) {
                    $message->to($user->email)
                        ->subject('Your Bantay Basura ' . $certificate->tier . ' Certificate')
                        ->attach($path, ['as' => 'Bantay-Basura-' . str_replace(' ', '-', $certificate->tier) . '-Certificate.pdf', 'mime' => 'application/pdf']);
                }
            );
            $certificate->forceFill(['email_sent_at' => now()])->save();
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    public function filePath(User $user, VolunteerCertificate $certificate): string
    {
        abort_unless($certificate->user_id === $user->id, 404);
        return $this->writePdf($user, $certificate);
    }

    private function writePdf(User $user, VolunteerCertificate $certificate): string
    {
        $directory = storage_path('app/private/volunteer-certificates');
        if (!is_dir($directory)) {
            mkdir($directory, 0750, true);
        }
        $path = $directory . '/certificate-' . $certificate->id . '.pdf';
        if (is_file($path)) {
            return $path;
        }

        $name = $this->pdfText($user->name);
        $tier = $this->pdfText($certificate->tier);
        $date = $certificate->awarded_at->format('F j, Y');
        $reference = 'BB-CERT-' . str_pad((string) $certificate->id, 6, '0', STR_PAD_LEFT);
        $content = "q\n0.07 0.22 0.10 RG 5 w 35 35 772 532 re S\n0.85 0.48 0.12 RG 1.5 w 47 47 788 508 re S\nQ\n";
        $content .= "BT /F1 28 Tf 0.07 0.22 0.10 rg 175 490 Td (BANTAY BASURA) Tj ET\n";
        $content .= "BT /F1 15 Tf 0.35 0.35 0.35 rg 255 455 Td (CERTIFICATE OF RECOGNITION) Tj ET\n";
        $content .= "BT /F1 13 Tf 0.25 0.25 0.25 rg 260 390 Td (This certificate is proudly presented to) Tj ET\n";
        $content .= "BT /F2 30 Tf 0.07 0.22 0.10 rg 100 335 Td ({$name}) Tj ET\n";
        $content .= "BT /F1 14 Tf 0.25 0.25 0.25 rg 270 285 Td (for achieving the volunteer tier) Tj ET\n";
        $content .= "BT /F2 24 Tf 0.85 0.40 0.10 rg 230 245 Td ({$tier}) Tj ET\n";
        $content .= "BT /F1 12 Tf 0.25 0.25 0.25 rg 300 190 Td (Awarded on {$date}) Tj ET\n";
        $content .= "0.07 0.22 0.10 RG 1 w 310 135 m 565 135 l S\n";
        $content .= "BT /F1 11 Tf 0.25 0.25 0.25 rg 355 118 Td (Bantay Basura Community Program) Tj ET\n";
        $content .= "BT /F1 9 Tf 0.35 0.35 0.35 rg 350 75 Td ({$reference}) Tj ET\n";

        $objects = [];
        $objects[] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
        $objects[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>';
        $objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';
        $objects[] = '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . "endstream";
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1) . " 0 obj\n{$object}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 7\n0000000000 65535 f \n";
        for ($i = 1; $i <= 6; $i++) {
            $pdf .= sprintf('%010d 00000 n ', $offsets[$i]) . "\n";
        }
        $pdf .= "trailer\n<< /Size 7 /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
        file_put_contents($path, $pdf, LOCK_EX);
        return $path;
    }

    private function pdfText(string $value): string
    {
        $value = iconv('UTF-8', 'Windows-1252//TRANSLIT', $value) ?: $value;
        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', '', ' '], $value);
    }
}
