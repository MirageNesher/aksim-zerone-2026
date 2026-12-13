<x-filament-panels::page>
    <x-filament::section
        heading="Настройка фейк-интеграций"
        description="Переключайте режим имитации сбоев (fake_services_error_mode) и управляйте тестовой базой данных."
    >
        <form wire:submit.prevent>
            {{ $this->form }}
        </form>
    </x-filament::section>
</x-filament-panels::page>
