<?php
declare(strict_types=1);

namespace App\Image;

final class Renderer
{
    public function renderImage(string $url, string $alt = '', array $attributes = []): string
    {
        $safeUrl = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeAlt = htmlspecialchars($alt, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $attributesString = $this->buildAttributesString($attributes);

        return sprintf('<img src="%s" alt="%s" %s/>', $safeUrl, $safeAlt, $attributesString);
    }

    private function buildAttributesString(array $attributes): string
    {
        if (empty($attributes)) {
            return '';
        }

        $parts = [];
        foreach ($attributes as $name => $value) {
            if ($value === null || $value === false) {
                continue;
            }

            if ($value === true) {
                $parts[] = htmlspecialchars((string)$name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                continue;
            }

            $parts[] = sprintf(
                '%s="%s"',
                htmlspecialchars((string)$name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            );
        }

        return implode(' ', $parts) . ' ';
    }
}
