<?php

namespace App\Filament\Resources\SearchSteps\Pages;

use App\Filament\Resources\SearchSteps\SearchStepResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSearchSteps extends ListRecords
{
    protected static string $resource = SearchStepResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
