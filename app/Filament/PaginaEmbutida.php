<?php

namespace App\Filament;

use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;

abstract class PaginaEmbutida extends Page
{
    protected string $view = 'filament.pages.embutida';

    public string $destino = '';

    abstract protected function rotaEmbutida(): string;

    public function mount(): void
    {
        $this->destino = route($this->rotaEmbutida(), ['embed' => 1]);
    }

    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    public function getHeading(): string|Htmlable|null
    {
        return null;
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }
}
