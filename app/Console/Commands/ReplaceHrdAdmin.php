<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ReplaceHrdAdmin extends Command
{
    protected $signature = 'hrd:replace-admin';

    protected $description = 'Replace the HRD admin credentials using NEW_ADMIN_EMAIL and NEW_ADMIN_PASSWORD env vars';

    public function handle(): int
    {
        $email = env('NEW_ADMIN_EMAIL');
        $password = env('NEW_ADMIN_PASSWORD');

        if (! $email || ! $password) {
            $this->error('Set NEW_ADMIN_EMAIL and NEW_ADMIN_PASSWORD first.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($email, $password) {
            $existing = User::where('email', $email)->first();
            $olds = User::where('role', 'hrd')->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))->orderBy('id')->get();

            // Reuse the first old HRD row so messages it sent are kept; delete any other old HRD accounts.
            $target = $existing ?? $olds->shift() ?? new User(['name' => 'Admin HRD PKA']);
            $target->email = $email;
            $target->password = Hash::make($password);
            $target->forceFill(['role' => 'hrd', 'is_active' => true])->save();

            foreach ($olds as $old) {
                DB::table('application_messages')->where('sender_id', $old->id)->update(['sender_id' => $target->id]);
                $old->delete();
            }
        });

        $this->info("Admin HRD sekarang: {$email}. Akun lama sudah diganti/dihapus.");

        return self::SUCCESS;
    }
}
