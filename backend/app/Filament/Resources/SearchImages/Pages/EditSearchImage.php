<?php

namespace App\Filament\Resources\SearchImages\Pages;

use App\Filament\Resources\SearchImages\SearchImageResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSearchImage extends EditRecord
{
    protected static string $resource = SearchImageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
