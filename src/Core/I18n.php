<?php
declare(strict_types=1);

namespace App\Core;

final class I18n
{
    private static ?self $instance = null;
    private string $lang = 'en';
    private array $dict = [];

    private function __construct()
    {
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function setLang(string $lang): void
    {
        $this->lang = in_array($lang, ['en', 'es'], true) ? $lang : 'en';
        $this->loadDictionary();
    }

    public function lang(): string
    {
        return $this->lang;
    }

    private function loadDictionary(): void
    {
        $file = App::getInstance()->rootPath('content/i18n/' . $this->lang . '.json');
        if (is_file($file)) {
            $decoded = json_decode((string)file_get_contents($file), true);
            $this->dict = is_array($decoded) ? $decoded : [];
        } else {
            $this->dict = [];
        }
    }

    public function t(string $key, array $replace = []): string
    {
        $text = $this->dict[$key] ?? $key;
        foreach ($replace as $k => $v) {
            $text = str_replace(':' . $k, (string)$v, $text);
        }
        return $text;
    }

    public function switchUrl(string $targetLang, Request $request): string
    {
        $path = $request->path();
        return App::getInstance()->url($path, $targetLang === 'es' ? 'es' : null);
    }
}

