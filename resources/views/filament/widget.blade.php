<x-filament-widgets::widget>
    <x-filament::section heading="Where you're signed in" description="Sign out of any session you don't recognise.">
        <x-sessions::list :history="$history" :heading="false" />
    </x-filament::section>
</x-filament-widgets::widget>
