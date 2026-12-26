<?php

namespace App\Data;

use App\Services\Settings\StoreSettings;

final readonly class BannerData
{
    public function __construct(
        public string $title,
        public ?string $subtitle,
        public string $image,
        public ?string $imageSmall = null,
        public ?string $imageFallback = null,
    ) {}

    public function imageUrl(): string
    {
        return StoreSettings::assetUrl($this->image);
    }

    public function imageSmallUrl(): string
    {
        return StoreSettings::assetUrl($this->imageSmall ?: $this->image);
    }

    public function imageFallbackUrl(): string
    {
        return StoreSettings::assetUrl($this->imageFallback ?: $this->image);
    }

    /** Divide o título em duas partes: a segunda recebe o destaque azul. */
    public function titleParts(): array
    {
        return array_pad(preg_split('/(?<=[.!?])\s+/u', $this->title, 2), 2, null);
    }
}
