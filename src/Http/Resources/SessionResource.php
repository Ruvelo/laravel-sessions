<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Ruvelo\Sessions\Models\AuthSession;

/**
 * @mixin AuthSession
 */
final class SessionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var AuthSession $session */
        $session = $this->resource;

        return [
            'id' => $session->id,
            'device' => DeviceData::from($session),
            'location' => $session->location,
            'ip_address' => $session->ip_address,
            'current' => $session->isCurrent($request),
            'active_now' => $session->isActiveNow($request),
            'remembered' => $session->remembered,
            'signed_in_at' => $session->created_at->toIso8601String(),
            'last_active_at' => $session->last_active_at?->toIso8601String(),
        ];
    }
}
