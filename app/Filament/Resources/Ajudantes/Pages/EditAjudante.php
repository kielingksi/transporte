<?php

namespace App\Filament\Resources\Ajudantes\Pages;

use App\Filament\Resources\Ajudantes\AjudanteResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAjudante extends EditRecord
{
    protected static string $resource = AjudanteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
