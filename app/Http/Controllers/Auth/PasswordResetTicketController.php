<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\RecoveryTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PasswordResetTicketController extends Controller
{
    public function showForm(string $token): View|RedirectResponse
    {
        $hashedToken = hash('sha256', $token);
        $ticket = RecoveryTicket::where('token_reset', $hashedToken)
            ->whereNotIn('status', ['resolved', 'rejected', 'expired'])
            ->where('expires_at', '>', now())
            ->first();

        if (! $ticket) {
            return redirect()->route('login')
                ->with('error', 'Tautan reset password ini tidak valid, kedaluwarsa, atau sudah pernah digunakan.');
        }

        return view('auth.reset-password-ticket', ['token' => $token]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => 'required|string',
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
        ]);

        return DB::transaction(function () use ($request) {
            $hashedToken = hash('sha256', (string) $request->token);
            $ticket = RecoveryTicket::where('token_reset', $hashedToken)
                ->whereNotIn('status', ['resolved', 'rejected', 'expired'])
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if (! $ticket) {
                return redirect()->route('login')
                    ->with('error', 'Tautan reset sudah tidak valid atau kedaluwarsa.');
            }

            $user = $ticket->user;

            if (Hash::check($request->password, $user->password)) {
                return back()->withErrors(['password' => 'Password baru tidak boleh sama dengan password lama.']);
            }

            $user->password = Hash::make($request->password);
            $user->remember_token = Str::random(60);
            $user->save();

            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            $ticket->update(['status' => 'resolved', 'token_reset' => null]);

            return redirect()->route('login')
                ->with('success', 'Password Anda berhasil diubah! Silakan login dengan password baru Anda.');
        });
    }
}
