<?php

namespace App\Services\Cbt;

use App\Models\Siswa;
use App\Models\Ujian;
use App\Models\UjianSiswa;

class CbtTokenService
{
    public function isEnabled(): bool
    {
        return (bool) config('cbt.enabled', false)
            && strlen((string) config('cbt.secret', '')) >= 16;
    }

    /**
     * Issue a short-lived HMAC-SHA256 signed student token for the Go CBT sidecar.
     *
     * @param  int[]  $validSoalIds
     */
    public function issueStudentToken(UjianSiswa $ujianSiswa, Ujian $ujian, Siswa $siswa, array $validSoalIds): string
    {
        $now = now()->timestamp;
        $maxTtl = max(300, (int) config('cbt.token_ttl_seconds', 14400));

        $deadlineUnix = 0;
        if ((int) $ujian->durasi_menit > 0 || $ujian->tanggal_selesai) {
            $ujianSiswa->setRelation('ujian', $ujian);
            $remaining = $ujianSiswa->remainingSeconds();
            $deadlineUnix = $now + max(0, $remaining);
            $exp = min($now + $maxTtl, $deadlineUnix + 900);
        } else {
            $exp = $now + $maxTtl;
        }

        $claims = [
            'role' => 'student',
            'ujian_id' => (int) $ujian->id,
            'ujian_siswa_id' => (int) $ujianSiswa->id,
            'siswa_id' => (int) $siswa->id,
            'nama_siswa' => (string) $siswa->nama_lengkap,
            'valid_soal_ids' => array_values(array_unique(array_map('intval', $validSoalIds))),
            'deadline_unix' => $deadlineUnix,
            'iat' => $now,
            'exp' => $exp,
        ];

        return $this->sign($claims);
    }

    /**
     * Issue a short-lived HMAC-SHA256 signed proctor token for SSE live proctoring.
     */
    public function issueProctorToken(Ujian $ujian, int $guruId): string
    {
        $now = now()->timestamp;
        $ttl = max(300, (int) config('cbt.token_ttl_seconds', 14400));

        $claims = [
            'role' => 'proctor',
            'ujian_id' => (int) $ujian->id,
            'guru_id' => $guruId,
            'iat' => $now,
            'exp' => $now + $ttl,
        ];

        return $this->sign($claims);
    }

    /**
     * Verify HMAC-SHA256 signature and timestamp replay window from Go batch-flush callback.
     */
    public function verifyCallbackSignature(string $rawBody, string $timestampHeader, string $signatureHeader): bool
    {
        $secret = (string) config('cbt.secret', '');
        if (strlen($secret) < 16 || $timestampHeader === '' || $signatureHeader === '') {
            return false;
        }

        if (! ctype_digit($timestampHeader)) {
            return false;
        }

        $timestamp = (int) $timestampHeader;
        $tolerance = max(10, (int) config('cbt.timestamp_tolerance_seconds', 60));
        if (abs(now()->timestamp - $timestamp) > $tolerance) {
            return false;
        }

        $expected = 'sha256=' . hash_hmac('sha256', "{$timestamp}.{$rawBody}", $secret);

        return hash_equals($expected, trim($signatureHeader));
    }

    public function signCallback(int $timestamp, string $rawBody): string
    {
        $secret = (string) config('cbt.secret', '');

        return 'sha256=' . hash_hmac('sha256', "{$timestamp}.{$rawBody}", $secret);
    }

    private function sign(array $claims): string
    {
        $secret = (string) config('cbt.secret', '');
        if (strlen($secret) < 16) {
            throw new \RuntimeException('CBT_ENGINE_SECRET must be at least 16 characters.');
        }

        $payload = $this->base64UrlEncode(json_encode($claims, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $signature = $this->base64UrlEncode(hash_hmac('sha256', $payload, $secret, true));

        return "{$payload}.{$signature}";
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
