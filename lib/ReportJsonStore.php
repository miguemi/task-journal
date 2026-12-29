<?php
declare(strict_types=1);

final class ReportJsonStore
{
    public const MAX_BYTES = 20 * 1024 * 1024;

    public function __construct(private readonly string $directory)
    {
    }

    public function read(): mixed
    {
        return $this->withLock(LOCK_SH, fn (): mixed => $this->load());
    }

    public function update(callable $change, bool $checkSize): array
    {
        return $this->withLock(LOCK_EX, function () use ($change, $checkSize): array {
            $data = $change($this->load());
            $this->save($data, $checkSize);
            return $data;
        });
    }

    private function load(): mixed
    {
        $json = @file_get_contents($this->directory . '/reportes.json');
        if ($json === false) {
            throw new RuntimeException('No se pudo leer el archivo de datos.');
        }
        return json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    }

    private function save(array $data, bool $checkSize): void
    {
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
        if ($checkSize && strlen($json) > self::MAX_BYTES) {
            throw new InvalidArgumentException('El JSON supera los 20 MB. Reduce las capturas o elimina notas que ya no necesites.');
        }
        $temporary = @tempnam($this->directory, '.reportes-');
        if ($temporary === false) {
            throw new RuntimeException('No se pudieron guardar los cambios.');
        }
        try {
            if (@file_put_contents($temporary, $json) !== strlen($json)
                || !@rename($temporary, $this->directory . '/reportes.json')) {
                throw new RuntimeException('No se pudieron guardar los cambios.');
            }
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }
    }

    private function withLock(int $mode, callable $operation): mixed
    {
        if (!is_dir($this->directory) && !@mkdir($this->directory, 0700, true) && !is_dir($this->directory)) {
            throw new RuntimeException('No se pudo crear la carpeta de datos.');
        }
        $lock = @fopen($this->directory . '/reportes.lock', 'c');
        if ($lock === false) {
            throw new RuntimeException('No se pudo acceder al archivo de datos.');
        }
        try {
            if (!@flock($lock, $mode)) {
                throw new RuntimeException('No se pudo acceder al archivo de datos.');
            }
            return $operation();
        } finally {
            fclose($lock);
        }
    }
}
