<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

trait HasPhotos
{
    protected static function bootHasPhotos(): void
    {
        static::saving(function ($model) {
            $max = $model::MAX_PHOTOS;

            if (count((array) $model->photos) > $max) {
                throw ValidationException::withMessages([
                    'photos' => "Chỉ được lưu tối đa {$max} ảnh.",
                ]);
            }
        });

        static::updated(function ($model) {
            if (! $model->wasChanged('photos')) {
                return;
            }

            $removed = array_diff(
                array_values((array) $model->getOriginal('photos')),
                array_values((array) $model->photos),
            );

            if ($removed !== []) {
                Storage::disk($model::PHOTO_DISK)->delete($removed);
            }
        });

        static::deleted(function ($model) {
            $files = array_values((array) $model->photos);

            if ($files !== []) {
                Storage::disk($model::PHOTO_DISK)->delete($files);
            }
        });
    }
}
