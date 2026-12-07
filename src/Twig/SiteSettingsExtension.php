<?php

namespace App\Twig;

use App\Repository\SettingRepository;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class SiteSettingsExtension extends AbstractExtension
{
    public function __construct(private readonly SettingRepository $settings) {}

    public function getFunctions(): array
    {
        return [
            new TwigFunction('site_setting', $this->setting(...)),
            new TwigFunction('site_social_url', $this->socialUrl(...)),
            new TwigFunction('site_whatsapp_number', $this->whatsappNumber(...)),
        ];
    }

    public function setting(string $name, string $default = ''): string
    {
        return $this->settings->findOneBy(['name' => $name])?->getValue() ?? $default;
    }

    public function socialUrl(string $name, string $default = ''): string
    {
        $url = $this->setting($name, $default);
        return str_starts_with($url, 'https://') ? $url : $default;
    }

    public function whatsappNumber(): string
    {
        $number = preg_replace('/\D+/', '', $this->setting('whatsapp_number', '21600000000'));
        return $number !== '' ? $number : '21600000000';
    }
}
