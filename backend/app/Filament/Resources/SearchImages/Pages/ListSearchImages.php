<?php

namespace App\Filament\Resources\SearchImages\Pages;

use App\Filament\Resources\SearchImages\SearchImageResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSearchImages extends ListRecords
{
    protected static string $resource = SearchImageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
