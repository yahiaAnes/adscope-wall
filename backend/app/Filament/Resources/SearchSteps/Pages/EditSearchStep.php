<?php

namespace App\Filament\Resources\SearchSteps\Pages;

use App\Filament\Resources\SearchSteps\SearchStepResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSearchStep extends EditRecord
{
    protected static string $resource = SearchStepResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
