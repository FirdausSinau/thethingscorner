<?php

namespace App\Services;

use App\Models\PrivacyConsent;
use App\Models\User;
use Illuminate\Http\Request;

class ConsentService
{
    /**
     * Catat persetujuan privacy policy dan/atau terms untuk user atau guest.
     *
     * @param  array<int, string>  $types
     */
    public function record(
        Request $request,
        array $types,
        ?User $user = null,
        ?string $guestEmail = null,
    ): void {
        $version = (string) config('privacy.version', '2026-12-draft');
        $acceptedAt = now();
        $ip = $request->ip();
        $agent = mb_substr((string) $request->userAgent(), 0, 1000);

        foreach ($types as $type) {
            if (! in_array($type, [
                PrivacyConsent::TYPE_PRIVACY_POLICY,
                PrivacyConsent::TYPE_TERMS,
                PrivacyConsent::TYPE_MARKETING,
            ], true)) {
                continue;
            }

            PrivacyConsent::create([
                'user_id' => $user?->id,
                'guest_email' => $user ? null : $guestEmail,
                'type' => $type,
                'version' => $version,
                'accepted_at' => $acceptedAt,
                'ip_address' => $ip,
                'user_agent' => $agent,
            ]);
        }
    }
}
