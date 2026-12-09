<?php

namespace App\Filament\Resources\Conferentes\Pages;

use App\Filament\Resources\Conferentes\ConferenteResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListConferentes extends ListRecords
{
    protected static string $resource = ConferenteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
