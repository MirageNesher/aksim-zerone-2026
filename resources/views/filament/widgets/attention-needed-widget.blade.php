<x-filament-widgets::widget>
    <x-filament::section
        heading="Требует внимания"
        description="Оперативные показатели по заказам, складу, отзывам и интеграциям"
        icon="heroicon-o-exclamation-circle"
    >
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($this->getItems() as $item)
                <a
                    href="{{ $item['url'] }}"
                    class="flex items-start justify-between gap-3 rounded-xl border border-gray-200 bg-white p-4 transition hover:border-primary-500 dark:border-white/10 dark:bg-gray-900 dark:hover:border-primary-400"
                >
                    <div class="space-y-1">
                        <div class="flex items-center gap-2 text-sm font-semibold text-gray-900 dark:text-white">
                            <x-filament::icon
                                :icon="$item['icon']"
                                class="h-5 w-5 text-primary-500"
                            />
                            <span>{{ $item['label'] }}</span>
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            {{ $item['description'] }}
                        </p>
                    </div>

                    <x-filament::badge :color="$item['color']" size="lg">
                        {{ $item['count'] }}
                    </x-filament::badge>
                </a>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
