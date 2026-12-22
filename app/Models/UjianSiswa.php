<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UjianSiswa extends Model
{
    use HasFactory;

    protected $table = 'ujian_siswa';

    protected $fillable = [
        'ujian_id',
        'siswa_id',
        'current_soal_ujian_id',
        'current_nomor_soal',
        'waktu_mulai',
        'waktu_selesai',
        'last_activity_at',
        'last_heartbeat_at',
        'nilai',
        'status',
        'pengulangan_ke',
        'nilai_terbaik',
        'answered_count',
        'doubt_count',
        'visited_count',
        'focus_lost_count',
        'focus_lost_total_seconds',
        'active_focus_lost_at',
    ];

    protected $casts = [
        'waktu_mulai' => 'datetime',
        'waktu_selesai' => 'datetime',
        'last_activity_at' => 'datetime',
        'last_heartbeat_at' => 'datetime',
        'nilai' => 'decimal:2',
        'answered_count' => 'integer',
        'doubt_count' => 'integer',
        'visited_count' => 'integer',
        'focus_lost_count' => 'integer',
        'focus_lost_total_seconds' => 'integer',
        'active_focus_lost_at' => 'datetime',
    ];

    // Relationships
    public function ujian()
    {
        return $this->belongsTo(Ujian::class);
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }

    public function jawabanSiswa()
    {
        return $this->hasMany(JawabanSiswa::class);
    }

    public function currentSoalUjian()
    {
        return $this->belongsTo(SoalUjian::class, 'current_soal_ujian_id');
    }

    public function soalStatuses()
    {
        return $this->hasMany(UjianSiswaSoalStatus::class);
    }

    public function pengawasanLogs()
    {
        return $this->hasMany(UjianPengawasanLog::class);
    }

    // Helper: Hitung sisa waktu ujian dalam detik (tanpa memutasi waktu_mulai)
    public function remainingSeconds(): int
    {
        if (! $this->waktu_mulai || ! $this->ujian) {
            return 0;
        }

        $now = now();
        $examEnd = $this->ujian->tanggal_selesai ? $this->ujian->tanggal_selesai->copy() : null;

        // Jika durasi 0, waktu tak terbatas kecuali batas tanggal_selesai ujian
        if ((int) $this->ujian->durasi_menit === 0) {
            if (! $examEnd) {
                return 999999 * 60;
            }
            $deadlineWithTolerance = $examEnd->copy()->addMinutes(1);

            return max(0, (int) $now->diffInSeconds($deadlineWithTolerance, false));
        }

        $deadline = $this->waktu_mulai->copy()->addMinutes((int) $this->ujian->durasi_menit);

        if ($examEnd && $examEnd->lt($deadline)) {
            $deadline = $examEnd;
        }

        // Tambah toleransi waktu (buffer) 1 menit untuk latency jaringan
        $deadlineWithTolerance = $deadline->copy()->addMinutes(1);

        // Hitung selisih dalam detik (signed: negatif jika sudah lewat deadline)
        return max(0, (int) $now->diffInSeconds($deadlineWithTolerance, false));
    }

    // Helper: Hitung sisa waktu ujian dalam menit
    public function remainingTime(): int
    {
        if ($this->waktu_mulai && $this->ujian && (int) $this->ujian->durasi_menit === 0 && ! $this->ujian->tanggal_selesai) {
            return 999999;
        }

        $seconds = $this->remainingSeconds();

        return $seconds > 0 ? (int) ceil($seconds / 60) : 0;
    }

    // Helper: Cek apakah waktu ujian habis
    public function isTimeUp(): bool
    {
        if ($this->ujian && (int) $this->ujian->durasi_menit === 0 && ! $this->ujian->tanggal_selesai) {
            return false; // Unlimited time
        }

        return $this->remainingSeconds() <= 0;
    }
}
