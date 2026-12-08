<?php

namespace App\Http\Controllers\Admin;

use App\Models\Slider;
use Illuminate\Database\Eloquent\Model;

class SliderController extends ResourceController
{
    use Concerns;

    protected function model(): string { return Slider::class; }
    protected function route(): string { return 'sliders'; }
    protected function labels(): array { return ['slide', 'Hero slider']; }
    protected function icon(): string { return 'images'; }
    protected function searchable(): array { return ['title', 'text']; }
    protected function with(): array { return ['category']; }

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'section' => 'Slide', 'rules' => ['required', 'string', 'max:255']],
            ['name' => 'text', 'label' => 'Text', 'type' => 'textarea', 'section' => 'Slide'],
            ['name' => 'button_text', 'label' => 'Button text', 'type' => 'text', 'section' => 'Button', 'placeholder' => 'আরও জানুন', 'hint' => 'Empty = "আরও জানুন".'],
            ['name' => 'button_url', 'label' => 'Button link', 'type' => 'url', 'section' => 'Button', 'placeholder' => '/projects/flood-relief'],
            ['name' => 'project_category_id', 'label' => 'Category (colour when there is no image)', 'type' => 'select', 'section' => 'Slide', 'options' => $this->categoryOptions()],
            ['name' => 'image', 'label' => 'Image', 'type' => 'image', 'col' => 'side', 'section' => 'Image', 'hint' => 'Full width, 1600 × 900 or bigger. Empty = category colour + icon.'],
            ['name' => 'image_alt', 'label' => 'Image alt text', 'type' => 'text', 'col' => 'side', 'section' => 'Image'],
            ...$this->visibility(),
        ];
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Image', 'type' => 'image', 'value' => fn ($m) => $m->fileUrl('image')],
            ['label' => 'Slide', 'type' => 'title', 'value' => fn ($m) => $m->title, 'sub' => fn ($m) => $m->button_url ?: 'No button link'],
            ['label' => 'Category', 'type' => 'dot', 'value' => fn ($m) => $this->categoryDot($m)],
        ];
    }
}
