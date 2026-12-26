<x-filament-widgets::widget>
    <x-filament::section :heading="__('sessions::sessions.widget.heading')" :description="__('sessions::sessions.widget.description')">
        <x-sessions::list :history="$history" :heading="false" />
    </x-filament::section>
</x-filament-widgets::widget>
