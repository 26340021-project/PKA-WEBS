<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const ENCRYPTED_COLUMNS = [
        'birth_place',
        'birth_date',
        'nik',
        'address',
        'gender',
        'mother_name',
        'emergency_contact_name',
        'emergency_contact_phone',
        'emergency_contact_address',
    ];

    public function up(): void
    {
        DB::table('candidate_profiles')
            ->select(['id', ...self::ENCRYPTED_COLUMNS])
            ->orderBy('id')
            ->chunkById(100, function ($profiles): void {
                foreach ($profiles as $profile) {
                    $updates = [];

                    foreach (self::ENCRYPTED_COLUMNS as $column) {
                        $value = $profile->{$column};

                        if ($value === null) {
                            continue;
                        }

                        if ($this->isEncryptionPayload($value)) {
                            Crypt::decryptString($value);

                            continue;
                        }

                        $updates[$column] = Crypt::encryptString($value);
                    }

                    if ($updates !== []) {
                        DB::table('candidate_profiles')
                            ->where('id', $profile->id)
                            ->update($updates);
                    }
                }
            });
    }

    public function down(): void
    {
        // Sensitive profile data must remain encrypted when rolling back application code.
    }

    private function isEncryptionPayload(string $value): bool
    {
        $decoded = base64_decode($value, true);
        if ($decoded === false) {
            return false;
        }

        $payload = json_decode($decoded, true);

        return is_array($payload)
            && isset($payload['iv'], $payload['value'], $payload['mac'])
            && array_key_exists('tag', $payload);
    }
};
