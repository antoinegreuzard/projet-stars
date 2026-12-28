<?php

namespace App\Http\Requests\Stars;

use App\Data\StarData;
use App\Enums\StarCategory;
use App\Rules\SafeImageDimensions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/**
 * Shared by the dashboard and the API. Authorization is done by the controllers, through StarPolicy.
 */
class SaveStarRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::enum(StarCategory::class)],
            'description' => ['nullable', 'string', 'max:5000'],
            'description_fr' => ['nullable', 'string', 'max:5000'],
            // Only the formats whose metadata can be removed. Safari sends a JPEG file in place of a HEIC photo.
            'image' => config()->boolean('demo.enabled')
                ? ['prohibited']
                : ['bail', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif,bmp', 'max:2048', new SafeImageDimensions],
            'remove_image' => ['sometimes', 'boolean'],
        ];
    }

    public function toData(): StarData
    {
        $image = $this->file('image');

        return new StarData(
            firstName: $this->string('first_name')->toString(),
            name: $this->string('name')->toString(),
            category: StarCategory::from($this->string('category')->toString()),
            description: $this->filled('description') ? $this->string('description')->toString() : null,
            image: $image instanceof UploadedFile ? $image : null,
            removeImage: $this->boolean('remove_image'),
            descriptionFr: $this->filled('description_fr') ? $this->string('description_fr')->toString() : null,
            // API clients written before this field do not send it: their updates must not erase it.
            keepDescriptionFr: $this->missing('description_fr'),
        );
    }
}
