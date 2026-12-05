<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;

/**
 * add/update by tanmay das 05-11-26: the public homepage's text, from
 * resources/content/homepage.json. In the view: $c('hero.subtitle') for a value, $c->list('faq.items') for a list.
 * A missing key renders empty instead of breaking the page. If the file is broken (a stray comma while editing),
 * the last good copy keeps the site up and the error goes to the log.
 */
class HomepageContent
{
    private array $data;

    public function __construct(?string $path = null)
    {
        $path = $path ?? resource_path('content/homepage.json');
        $backup = storage_path('app/homepage-content.last-good.json');

        $data = $this->read($path);
        if ($data !== null) {
            if (!is_file($backup) || filemtime($backup) < filemtime($path)) {
                @copy($path, $backup);
            }
        } else {
            Log::error('Homepage content could not be read, using the last good copy: ' . (is_file($path) ? json_last_error_msg() : 'file not found'));
            $data = $this->read($backup) ?? [];
        }
        $this->data = $data;
    }

    public function __invoke(string $key, $default = '')
    {
        return data_get($this->data, $key, $default);
    }

    public function list(string $key): array
    {
        $value = data_get($this->data, $key);

        return is_array($value) ? $value : [];
    }

    private function read(string $path): ?array
    {
        if (!is_file($path)) {
            return null;
        }
        $data = json_decode((string) file_get_contents($path), true);

        return is_array($data) ? $data : null;
    }
}
