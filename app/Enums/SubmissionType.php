<?php

namespace App\Enums;

enum SubmissionType: string
{
    case File = 'file';
    case Text = 'text';
    case Both = 'both';

    public function label(): string
    {
        return match ($this) {
            self::File => 'File upload',
            self::Text => 'Text answer',
            self::Both => 'File or text',
        };
    }

    public function acceptsFile(): bool
    {
        return $this === self::File || $this === self::Both;
    }

    public function acceptsText(): bool
    {
        return $this === self::Text || $this === self::Both;
    }
}
