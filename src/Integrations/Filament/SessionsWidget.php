<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\Integrations\Filament;

use Filament\Widgets\Widget;

/**
 * The signed-in person's sessions, with sign-out buttons, in a Filament
 * panel. Only usable with filament/widgets (Filament 4.14+ or 5) installed.
 * Add it to a page's getHeaderWidgets() or getFooterWidgets(), such as the
 * profile page, or a dashboard's ->widgets([...]).
 */
class SessionsWidget extends Widget
{
    protected string $view = 'sessions::filament.widget';

    protected int|string|array $columnSpan = 'full';

    /** Show the latest sign-ins under the sessions. */
    protected bool $history = false;

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return ['history' => $this->history];
    }
}
