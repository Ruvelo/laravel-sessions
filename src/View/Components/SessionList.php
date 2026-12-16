<?php

declare(strict_types=1);

namespace Ruvelo\Sessions\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\View\Component;
use Ruvelo\Sessions\Sessions;

/**
 * <x-sessions::list />: the signed-in person's sessions, with sign-out
 * buttons, for a page of your own such as the starter kits' Security
 * settings. <x-sessions::list history /> adds the latest sign-ins;
 * :heading="false" hides the heading (it stays there for screen readers).
 * It turns dark with the page (a `dark` class or data-theme="dark" on
 * <html>); theme="system" follows the device's setting instead.
 * Renders nothing for guests.
 */
final class SessionList extends Component
{
    public function __construct(
        public bool $history = false,
        public bool $heading = true,
        public string $theme = 'page',
    ) {}

    public function render(): View|string
    {
        $user = request()->user();

        if (! $user instanceof Model) {
            return '';
        }

        return view('sessions::components.list', [
            'sessions' => Sessions::for($user),
            'signIns' => $this->history ? Sessions::signIns($user) : new Collection,
        ]);
    }
}
