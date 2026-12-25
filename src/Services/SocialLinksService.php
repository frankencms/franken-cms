<?php

declare(strict_types=1);

namespace FrankenCms\Services;

use Daikazu\SocialLinks\Enums\SocialNetwork;

class SocialLinksService
{
    /**
     * Blade component prefix that exposes the daikazu/social-links icon views.
     */
    public const string ICON_PREFIX = 'franken-social-icon';

    /**
     * Get all configured social platforms
     *
     * @return array<string, array{label: string, url_pattern: string, icon: string|null, placeholder?: string}>
     */
    public function getPlatforms(): array
    {
        return config('franken-cms.social_platforms', $this->getDefaultPlatforms());
    }

    /**
     * Get platform options for select/dropdown fields
     *
     * @return array<string, string>
     */
    public function getPlatformOptions(): array
    {
        $platforms = $this->getPlatforms();
        $options = [];

        foreach ($platforms as $key => $config) {
            $options[$key] = $config['label'];
        }

        return $options;
    }

    /**
     * Get a specific platform configuration
     *
     * @return array{label: string, url_pattern: string, icon: string|null, placeholder?: string}|null
     */
    public function getPlatform(string $platform): ?array
    {
        return $this->getPlatforms()[$platform] ?? null;
    }

    /**
     * Resolve a platform value to a full URL
     *
     * If the value is already a URL (starts with http:// or https://), returns it as-is.
     * Otherwise, treats it as a username and constructs the URL using the platform's pattern.
     */
    public function resolveUrl(string $platform, string $value): ?string
    {
        if (empty($value)) {
            return null;
        }

        // If it's already a URL, return it
        if ($this->isUrl($value)) {
            return $value;
        }

        // Get the platform config
        $config = $this->getPlatform($platform);
        if (! $config || empty($config['url_pattern'])) {
            return null;
        }

        // Platforms without a URL of their own (e.g. website, donate) only accept full URLs
        if ($this->requiresFullUrl($config['url_pattern'])) {
            return null;
        }

        // Clean the username (remove @ prefix if present)
        $username = ltrim($value, '@');

        if (str_starts_with($config['url_pattern'], 'tel:')) {
            $username = (string) preg_replace('/[^\d+]/', '', $username);
        }

        // Replace {username} placeholder in the pattern
        return str_replace('{username}', $username, $config['url_pattern']);
    }

    /**
     * Get the icon component name for a platform
     *
     * Returns a Blade component name (e.g., 'franken-social-icon::github', 'lucide-cloud')
     * or null if no icon is configured.
     */
    public function getIcon(string $platform): ?string
    {
        $config = $this->getPlatform($platform);

        return $config['icon'] ?? null;
    }

    /**
     * Get the placeholder text for a platform input
     */
    public function getPlaceholder(string $platform): string
    {
        $config = $this->getPlatform($platform);

        if (! empty($config['placeholder'])) {
            return $config['placeholder'];
        }

        // Generate default placeholder from URL pattern
        if (! empty($config['url_pattern'])) {
            $pattern = $config['url_pattern'];

            if ($this->requiresFullUrl($pattern)) {
                return 'https://example.com';
            }

            if (str_starts_with($pattern, 'mailto:')) {
                return 'name@example.com';
            }

            if (str_starts_with($pattern, 'tel:')) {
                return '+1 555 123 4567';
            }

            // Replace {username} with example
            return str_replace('{username}', 'username', $pattern) . ' or @username';
        }

        return 'Enter username or URL';
    }

    /**
     * Validate a value for a specific platform
     *
     * Returns true if valid, or an error message string if invalid.
     */
    public function validateValue(string $platform, string $value): true | string
    {
        if (empty($value)) {
            return true; // Empty is allowed (optional field)
        }

        // If it's a URL, validate URL format
        if ($this->isUrl($value)) {
            if (! filter_var($value, FILTER_VALIDATE_URL)) {
                return 'Please enter a valid URL.';
            }

            return true;
        }

        $pattern = $this->getPlatform($platform)['url_pattern'] ?? '';

        if ($this->requiresFullUrl($pattern)) {
            return 'Please enter a full URL, starting with https://.';
        }

        if (str_starts_with($pattern, 'mailto:')) {
            return filter_var($value, FILTER_VALIDATE_EMAIL) ? true : 'Please enter a valid email address.';
        }

        if (str_starts_with($pattern, 'tel:')) {
            return preg_match('/^\+?[\d\s().\-]{3,30}$/', $value) ? true : 'Please enter a valid phone number.';
        }

        // Validate username format (alphanumeric, underscores, hyphens, dots, @)
        $username = ltrim($value, '@');
        if (! preg_match('/^[\w\-.]+$/u', $username)) {
            return 'Username can only contain letters, numbers, underscores, hyphens, and dots.';
        }

        // Check username length
        if (strlen($username) > 100) {
            return 'Username is too long (max 100 characters).';
        }

        return true;
    }

    /**
     * Check if a value looks like a URL
     */
    public function isUrl(string $value): bool
    {
        return (bool) preg_match('/^https?:\/\//i', $value);
    }

    /**
     * Check if a URL pattern is only the username placeholder, so the value itself must be the URL
     */
    protected function requiresFullUrl(string $pattern): bool
    {
        return $pattern === '{username}';
    }

    /**
     * Extract username from a URL if possible
     *
     * Attempts to parse the URL and extract the username portion.
     * Returns the original value if extraction fails.
     */
    public function extractUsername(string $platform, string $url): string
    {
        if (! $this->isUrl($url)) {
            return $url;
        }

        $config = $this->getPlatform($platform);
        if (! $config || empty($config['url_pattern'])) {
            return $url;
        }

        $originalUrl = $url;
        $url = $this->normalizeHost($url);

        // Convert pattern to regex
        $pattern = preg_quote($this->normalizeHost($config['url_pattern']), '/');
        $pattern = str_replace('\{username\}', '([^\/\?]+)', $pattern);

        // Support both http and https
        $pattern = str_replace('https\\:', 'https?\\:', $pattern);

        // Remove trailing slash requirement
        $pattern = rtrim($pattern, '\/');
        $pattern = '/^' . $pattern . '\/?$/i';

        if (preg_match($pattern, $url, $matches)) {
            return $matches[1];
        }

        return $originalUrl;
    }

    /**
     * Drop "www." and treat twitter.com as x.com, so saved links match either form
     */
    protected function normalizeHost(string $url): string
    {
        return (string) preg_replace(['/^(https?:\/\/)www\./i', '/^(https?:\/\/)twitter\.com/i'], ['$1', '$1x.com'], $url);
    }

    /**
     * Get the default platform configurations
     *
     * Every network in daikazu/social-links is included, so new ones appear when that
     * package is updated. It also takes over from a fallback once it adds that network.
     *
     * @return array<string, array{label: string, url_pattern: string, icon: string|null, placeholder?: string}>
     */
    protected function getDefaultPlatforms(): array
    {
        $platforms = [];

        foreach (SocialNetwork::cases() as $network) {
            $platforms[$network->value] = [
                'label'       => $network->label(),
                'url_pattern' => str_replace('<profileName>', '{username}', $network->getUrlPattern()),
                'icon'        => self::ICON_PREFIX . '::' . $network->value,
            ];
        }

        // Saved Discord values are invite codes, not the user IDs social-links expects
        $platforms['discord'] = [
            ...$platforms['discord'],
            'url_pattern' => 'https://discord.gg/{username}',
            'placeholder' => 'Invite code or https://discord.gg/...',
        ];

        return $platforms + $this->getFallbackPlatforms();
    }

    /**
     * Platforms that daikazu/social-links does not provide yet
     *
     * @return array<string, array{label: string, url_pattern: string, icon: string|null, placeholder?: string}>
     */
    protected function getFallbackPlatforms(): array
    {
        return [
            'mastodon' => [
                'label'       => 'Mastodon',
                'url_pattern' => 'https://mastodon.social/@{username}',
                'icon'        => 'lucide-message-circle',
                'placeholder' => 'Full URL (e.g., https://mastodon.social/@username)',
            ],
            'bluesky' => [
                'label'       => 'Bluesky',
                'url_pattern' => 'https://bsky.app/profile/{username}',
                'icon'        => 'lucide-cloud',
                'placeholder' => 'username.bsky.social or https://bsky.app/profile/...',
            ],
            'threads' => [
                'label'       => 'Threads',
                'url_pattern' => 'https://threads.net/@{username}',
                'icon'        => 'lucide-at-sign',
                'placeholder' => '@username or https://threads.net/@username',
            ],
            'dribbble' => [
                'label'       => 'Dribbble',
                'url_pattern' => 'https://dribbble.com/{username}',
                'icon'        => 'lucide-dribbble',
                'placeholder' => 'username or https://dribbble.com/username',
            ],
            'behance' => [
                'label'       => 'Behance',
                'url_pattern' => 'https://behance.net/{username}',
                'icon'        => 'lucide-palette',
                'placeholder' => 'username or https://behance.net/username',
            ],
            'medium' => [
                'label'       => 'Medium',
                'url_pattern' => 'https://medium.com/@{username}',
                'icon'        => 'lucide-book-open',
                'placeholder' => '@username or https://medium.com/@username',
            ],
            'devto' => [
                'label'       => 'DEV.to',
                'url_pattern' => 'https://dev.to/{username}',
                'icon'        => 'lucide-code',
                'placeholder' => 'username or https://dev.to/username',
            ],
            'stackoverflow' => [
                'label'       => 'Stack Overflow',
                'url_pattern' => 'https://stackoverflow.com/users/{username}',
                'icon'        => 'lucide-layers',
                'placeholder' => 'user-id or https://stackoverflow.com/users/...',
            ],
            'codepen' => [
                'label'       => 'CodePen',
                'url_pattern' => 'https://codepen.io/{username}',
                'icon'        => 'lucide-codepen',
                'placeholder' => 'username or https://codepen.io/username',
            ],
        ];
    }
}
