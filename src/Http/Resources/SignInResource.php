<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Ruvelo\Sessions\Models\SignIn;

/**
 * @mixin SignIn
 */
final class SignInResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var SignIn $signIn */
        $signIn = $this->resource;

        return [
            'id' => $signIn->id,
            'succeeded' => $signIn->succeeded,
            'new_device' => $signIn->new_device,
            'via_remember' => $signIn->via_remember,
            'device' => DeviceData::from($signIn),
            'location' => $signIn->location,
            'ip_address' => $signIn->ip_address,
            'at' => $signIn->created_at->toIso8601String(),
        ];
    }
}
