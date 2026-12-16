<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Location;

use Illuminate\Http\Request;

/**
 * Where a request comes from, for people to recognise their sessions:
 * "Lyon, France". Return null when you can't tell.
 */
interface LocationResolver
{
    public function locate(Request $request): ?string;
}
