<?php

namespace App\Filament\Resources\Ajudantes\Pages;

use App\Filament\Resources\Ajudantes\AjudanteResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAjudantes extends ListRecords
{
    protected static string $resource = AjudanteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
