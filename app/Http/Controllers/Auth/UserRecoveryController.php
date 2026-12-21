<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\RecoveryTicket;
use App\Models\User;
use App\Models\Siswa;
use App\Services\EmailRecoveryService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class UserRecoveryController extends Controller
{
    protected $emailService;

    public function __construct(EmailRecoveryService $emailService)
    {
        $this->emailService = $emailService;
    }

    public function index()
    {
        return view('auth.user-recovery');
    }

    public function store(Request $request)
    {
        $request->validate([
            'tipe_recovery' => 'required|in:lupa_username,lupa_password,lupa_keduanya',
            'identifier'    => 'required|string|max:255',
        ]);

        $tipe = $request->tipe_recovery;
        $identifier = $request->identifier;

        $user = $this->findUserByIdentifier($identifier);

        $genericSuccess = 'Jika identitas ditemukan dan memenuhi syarat, instruksi pemulihan telah dikirim ke email pemulihan terdaftar atau diteruskan ke Administrator sekolah.';

        if (! $user || $user->isAdmin() || $user->isKetuaPKBM()) {
            return redirect()->route('login')->with('info', $genericSuccess);
        }

        $targetEmail = $user->personal_email;

        $plainToken = null;
        $hashedToken = null;
        if (in_array($tipe, ['lupa_password', 'lupa_keduanya'])) {
            $plainToken = Str::random(64);
            $hashedToken = hash('sha256', $plainToken);
            // Delete old pending/sent tickets so only one active reset link exists at a time
            RecoveryTicket::where('user_id', $user->id)
                ->whereIn('status', ['pending_admin', 'processing', 'sent'])
                ->delete();
        }

        $ticket = RecoveryTicket::create([
            'user_id'       => $user->id,
            'tipe_recovery' => $tipe,
            'status'        => $targetEmail ? 'processing' : 'pending_admin',
            'token_reset'   => $hashedToken,
            'target_phone'  => $targetEmail, // Re-using column for target email
            'requested_ip'  => $request->ip(),
            'user_agent'    => $request->userAgent(),
            'expires_at'    => Carbon::now()->addHours(24),
        ]);

        // Log for debugging (tanpa membocorkan token)
        \Log::info('Recovery Ticket Created', [
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'user_role' => $user->attributes['role'] ?? $user->role_id,
            'has_personal_email' => ! empty($targetEmail),
            'status' => $ticket->status,
        ]);

        if (empty($targetEmail)) {
            app(\App\Services\NotificationService::class)->notifyAdminTicketPemulihan($ticket);

            return redirect()->route('login')->with('info', $genericSuccess);
        }

        $isSent = $this->emailService->sendTicketRecovery($ticket, $user, $plainToken);

        if ($isSent) {
            $ticket->update(['status' => 'sent']);
            $atPos = strpos($targetEmail, '@');
            $maskStart = ($atPos !== false && $atPos <= 3) ? 1 : 3;
            $maskLen = $atPos !== false ? max(1, $atPos - $maskStart) : 3;
            $redactedEmail = Str::mask($targetEmail, '*', $maskStart, $maskLen);

            return redirect()->route('login')->with('success', "Proses otomatis berhasil! Jika email sesuai ({$redactedEmail}), instruksi pemulihan telah dikirim. Silakan periksa kotak masuk Anda.");
        } else {
            $ticket->update(['status' => 'pending_admin']);
            app(\App\Services\NotificationService::class)->notifyAdminTicketPemulihan($ticket);

            return redirect()->route('login')->with('warning', 'Terdapat masalah pada sistem pengiriman email otomatis. Permintaan Anda telah diteruskan ke Administrator untuk diproses secara manual.');
        }
    }

    private function findUserByIdentifier(string $ident): ?User
    {
        $user = User::where('username', $ident)->orWhere('email', $ident)->orWhere('personal_email', $ident)->orWhere('phone', $ident)->first();
        if ($user) return $user;

        $siswa = Siswa::where('nisn', $ident)->orWhere('nis', $ident)->first();
        if ($siswa && $siswa->user_id) {
            return User::find($siswa->user_id);
        }

        $tenaga = \App\Models\TenagaPendidik::where('nip', $ident)->orWhere('telepon', $ident)->first();
        if ($tenaga && $tenaga->user_id) {
            return User::find($tenaga->user_id);
        }

        return null;
    }
}
