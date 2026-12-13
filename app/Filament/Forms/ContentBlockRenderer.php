<?php

namespace App\Filament\Forms;

use Athphane\FilamentEditorjs\Renderers\BlockRenderer;

class ContentBlockRenderer extends BlockRenderer
{
    public function __construct(private string $type) {}

    public function getType(): string
    {
        return $this->type;
    }

    public function render(array $block, array $config = []): string
    {
        return view('content.block', ['type' => $this->type, 'data' => $block['data'] ?? []])->render();
    }
}
