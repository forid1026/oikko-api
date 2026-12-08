<?php

namespace App\Models\Concerns;

use App\Support\FormFields;

trait ResolvesImages
{
    /** Storage path -> full public URL (null stays null). */
    protected function publicUrl(?string $path): ?string
    {
        return FormFields::url($path);
    }

    /** Public URL of any image column, e.g. $model->fileUrl('cover'). */
    public function fileUrl(string $column): ?string
    {
        return FormFields::url($this->{$column});
    }
}
