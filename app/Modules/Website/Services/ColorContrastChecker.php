<?php

namespace App\Modules\Website\Services;

class ColorContrastChecker
{
    public const float MIN_NORMAL_TEXT_RATIO = 4.5;

    public function normalizeHex(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = strtoupper(trim($value));
        if (preg_match('/^#[0-9A-F]{6}$/', $trimmed) === 1) {
            return $trimmed;
        }

        return null;
    }

    /**
     * Calculate WCAG 2.1 contrast ratio between two #RRGGBB colors (1.0 to 21.0).
     */
    public function contrastRatio(string $hexA, string $hexB): float
    {
        $lumA = $this->relativeLuminance($hexA);
        $lumB = $this->relativeLuminance($hexB);

        $lighter = max($lumA, $lumB);
        $darker = min($lumA, $lumB);

        return round(($lighter + 0.05) / ($darker + 0.05), 2);
    }

    /**
     * Inspect active colors for accessibility contrast issues without mutating owner choices.
     *
     * @param  array<string, string>  $tokens
     * @return list<array{pair: string, ratio: float, message: string, suggestion: string}>
     */
    public function evaluateTokens(array $tokens): array
    {
        $warnings = [];

        $bg = $this->normalizeHex($tokens['background'] ?? null) ?? '#FFFFFF';
        $surface = $this->normalizeHex($tokens['surface'] ?? null) ?? $bg;
        $textPrimary = $this->normalizeHex($tokens['text_primary'] ?? null) ?? '#111827';
        $textSecondary = $this->normalizeHex($tokens['text_secondary'] ?? null) ?? '#4B5563';
        $btnBg = $this->normalizeHex($tokens['button_background'] ?? null) ?? '#1D4ED8';
        $btnText = $this->normalizeHex($tokens['button_text'] ?? null) ?? '#FFFFFF';

        $primaryRatio = min($this->contrastRatio($textPrimary, $bg), $this->contrastRatio($textPrimary, $surface));
        if ($primaryRatio < self::MIN_NORMAL_TEXT_RATIO) {
            $suggested = $this->suggestAccessibleForeground($bg);
            $warnings[] = [
                'pair' => 'Primary Text / Background',
                'ratio' => $primaryRatio,
                'message' => "Primary text contrast against background is {$primaryRatio}:1 (below recommended 4.5:1).",
                'suggestion' => $suggested,
            ];
        }

        $secondaryRatio = min($this->contrastRatio($textSecondary, $bg), $this->contrastRatio($textSecondary, $surface));
        if ($secondaryRatio < self::MIN_NORMAL_TEXT_RATIO) {
            $suggested = $this->suggestAccessibleSecondaryForeground($bg);
            $warnings[] = [
                'pair' => 'Secondary Text / Background',
                'ratio' => $secondaryRatio,
                'message' => "Secondary text contrast against background is {$secondaryRatio}:1 (below recommended 4.5:1).",
                'suggestion' => $suggested,
            ];
        }

        $buttonRatio = $this->contrastRatio($btnText, $btnBg);
        if ($buttonRatio < self::MIN_NORMAL_TEXT_RATIO) {
            $suggested = $this->suggestAccessibleForeground($btnBg);
            $warnings[] = [
                'pair' => 'Button Text / Primary Colour',
                'ratio' => $buttonRatio,
                'message' => "Button text contrast on primary colour is {$buttonRatio}:1 (below recommended 4.5:1).",
                'suggestion' => $suggested,
            ];
        }

        return $warnings;
    }

    public function suggestAccessibleForeground(string $backgroundHex): string
    {
        return $this->contrastRatio('#111827', $backgroundHex) >= $this->contrastRatio('#FFFFFF', $backgroundHex)
            ? '#111827'
            : '#FFFFFF';
    }

    public function suggestAccessibleSecondaryForeground(string $backgroundHex): string
    {
        return $this->contrastRatio('#374151', $backgroundHex) >= $this->contrastRatio('#D1D5DB', $backgroundHex)
            ? '#374151'
            : '#D1D5DB';
    }

    private function relativeLuminance(string $hex): float
    {
        $clean = ltrim($hex, '#');
        $r = $this->linearizeChannel(hexdec(substr($clean, 0, 2)) / 255);
        $g = $this->linearizeChannel(hexdec(substr($clean, 2, 2)) / 255);
        $b = $this->linearizeChannel(hexdec(substr($clean, 4, 2)) / 255);

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    private function linearizeChannel(float $c): float
    {
        return $c <= 0.03928 ? ($c / 12.92) : pow(($c + 0.055) / 1.055, 2.4);
    }
}
