<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageSeo extends Model
{
    protected $fillable = [
        'page_key',
        'label',
        'path',
        'meta_title',
        'meta_description',
        'h1',
        'h2',
        'crawl_description',
    ];

    public function toApiArray(): array
    {
        return [
            'key' => $this->page_key,
            'label' => $this->label,
            'path' => $this->path,
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'h1' => $this->h1,
            'h2' => $this->h2,
            'crawl_description' => $this->crawl_description,
        ];
    }
}
