<x-filament-panels::page>
    <form wire:submit="save" class="fi-sc">
        {{ $this->form }}
        <x-filament::button type="submit" wire:target="save">Save settings</x-filament::button>
    </form>
</x-filament-panels::page>
