<?php

namespace App\Filament\Schemas\Components;

use Filament\Forms\Components\SpatieMediaLibraryFileUpload;

/**
 * The square picture of a category, design or flavour. Thumbnail and card
 * WebP versions are generated on upload (see HasProductImages).
 */
class ProductImageUpload
{
    public static function make(): SpatieMediaLibraryFileUpload
    {
        return SpatieMediaLibraryFileUpload::make('image')
            ->label(__('Picture'))
            ->hiddenLabel()
            ->collection('image')
            ->image()
            ->imageEditor()
            ->imageAspectRatio('1:1')
            ->automaticallyCropImagesToAspectRatio()
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->maxSize(5120)
            ->helperText(__('Square JPG, PNG or WebP, 5 MB max. At least 600 × 600 px looks best.'));
    }
}
