<?php

namespace App\Filament\Resources\Conferentes\Pages;

use App\Filament\Resources\Conferentes\ConferenteResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditConferente extends EditRecord
{
    protected static string $resource = ConferenteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
