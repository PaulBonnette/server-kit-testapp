<?php

namespace App\Filament\Resources\Documents\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class DocumentForm
{
    public static function configure(Schema $schema): Schema
    {
        $max = (int) config('testapp.max_upload_kb');

        return $schema
            ->components([
                TextInput::make('title')
                    ->required()
                    ->maxLength(255),
                // Saved on the public disk (storage/app/public), served at /storage/documents/...
                FileUpload::make('public_file')
                    ->label('Public file')
                    ->disk('public')
                    ->directory('documents')
                    ->visibility('public')
                    ->maxSize($max)
                    ->downloadable(),
                // Saved on the local disk (storage/app/private): only the download route serves it.
                FileUpload::make('private_file')
                    ->label('Private file')
                    ->disk('local')
                    ->directory('documents')
                    ->visibility('private')
                    ->maxSize($max),
            ]);
    }
}
