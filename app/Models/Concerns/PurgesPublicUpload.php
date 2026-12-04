<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

trait PurgesPublicUpload
{
    protected static function bootPurgesPublicUpload(): void
    {
        static::saving(function (Model $model): void {
            if (! $model->exists) {
                return;
            }

            foreach (static::publicUploadDiskColumns() as $column) {
                if (! $model->isDirty($column)) {
                    continue;
                }

                $original = $model->getOriginal($column);
                $current = $model->getAttribute($column);

                if (filled($original) && $original !== $current) {
                    static::deletePublicUploadIfStored((string) $original);
                }
            }
        });

        static::deleted(function (Model $model): void {
            foreach (static::publicUploadDiskColumns() as $column) {
                $path = $model->getAttribute($column);

                if (filled($path)) {
                    static::deletePublicUploadIfStored((string) $path);
                }
            }
        });
    }

    /**
     * @return list<string>
     */
    protected static function publicUploadDiskColumns(): array
    {
        return [];
    }

    protected static function deletePublicUploadIfStored(string $path): void
    {
        if (str_contains($path, '://') || str_starts_with($path, '/')) {
            return;
        }

        Storage::disk('public')->delete($path);
    }
}
