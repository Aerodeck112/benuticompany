<?php
declare(strict_types=1);

namespace Benuti;

/** Șabloane PHP simple. Variabilele se afișează numai prin e() sau rich(). */
final class View
{
    public static function render(string $view, array $data = [], ?string $layout = null, array $layoutData = []): string
    {
        $content = self::partial($view, $data);
        if ($layout === null) {
            return $content;
        }
        return self::partial($layout, $layoutData + $data + ['content' => $content]);
    }

    public static function partial(string $view, array $data = []): string
    {
        $file = BENUTI_ROOT . '/app/views/' . $view . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException('Șablon lipsă: ' . $view);
        }
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $file;
            return (string) ob_get_clean();
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
    }
}
