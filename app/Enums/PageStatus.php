<?php

namespace App\Enums;

enum PageStatus: int
{
    case INACTIVE = 0;
    case ACTIVE = 1;

    public function label(): string
    {
        return __('admin/cms.pages.status.'.strtolower($this->name));
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::ACTIVE => 'success',
            self::INACTIVE => 'secondary',
        };
    }

    public function isActive(): bool
    {
        return $this === self::ACTIVE;
    }

    /**
     * @return array{value: int, key: string, label: string, badgeColor: string}
     */
    public function toArray(): array
    {
        return [
            'value' => $this->value,
            'key' => $this->name,
            'label' => $this->label(),
            'badgeColor' => $this->badgeColor(),
        ];
    }
}
