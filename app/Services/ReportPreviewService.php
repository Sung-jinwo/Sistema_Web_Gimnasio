<?php

namespace App\Services;

use Generator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use RuntimeException;

class ReportPreviewService
{
    public const POR_PAGINA = 15;

    public const MAX_POR_USUARIO = 2;

    public const TTL_MINUTOS = 30;

    public function store(string $title, array $headings, iterable $rows, string $source = 'reportes', array $contexto = []): string
    {
        $id = (string) Str::uuid();
        $dir = $this->directorio($id);
        if (! is_dir($dir) && ! mkdir($dir, 0700, true) && ! is_dir($dir)) {
            throw new RuntimeException('No se pudo crear el archivo del reporte.');
        }
        $file = fopen($dir.'/rows.ndjson', 'xb');
        $index = fopen($dir.'/offsets.bin', 'xb');
        $total = 0;
        try {
            if (! $file || ! $index) {
                throw new RuntimeException('No se pudo preparar el reporte.');
            }
            foreach ($rows as $row) {
                if ($total % self::POR_PAGINA === 0) {
                    $this->escribir($index, pack('J', ftell($file)));
                }
                $this->escribir($file, json_encode($row, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION)."\n");
                $total++;
            }
            fclose($file);
            fclose($index);
            $this->guardarMetadata($id, ['title' => $title, 'headings' => array_values($headings), 'total' => $total,
                'source' => $source, 'user' => (int) auth()->id(), 'created' => now()->timestamp,
                'expires' => now()->addMinutes(self::TTL_MINUTOS)->timestamp, 'contexto' => $contexto]);
            $this->registrarEnIndice((int) auth()->id(), $id);
        } catch (\Throwable $error) {
            if (is_resource($file)) {
                fclose($file);
            }
            if (is_resource($index)) {
                fclose($index);
            }
            $this->olvidar($id);
            throw $error;
        }

        return $id;
    }

    public function obtener(string $id): ?array
    {
        if (! preg_match('/^[a-f0-9]{8}-(?:[a-f0-9]{4}-){3}[a-f0-9]{12}$/iD', $id)) {
            return null;
        }
        $path = $this->directorio($id).'/meta.json';

        return is_file($path) ? json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR) : null;
    }

    public function requerir(string $id, string $source): array
    {
        $data = $this->obtener($id);
        abort_unless($data && $data['user'] === (int) auth()->id() && $data['source'] === $source, 404);
        abort_unless($this->vigente($data), 410, 'La vista previa expiró. Vuelve a generar el reporte.');

        return $data;
    }

    public function vigente(?array $data): bool
    {
        return $data && $data['expires'] >= now()->timestamp;
    }

    public function pagina(string $id, array $query = [], string $path = ''): LengthAwarePaginator
    {
        $data = $this->obtener($id);
        abort_unless($data && $this->vigente($data), 410, 'La vista previa expiró.');
        $page = min(max(1, (int) ($query['page'] ?? 1)), max(1, (int) ceil($data['total'] / self::POR_PAGINA)));
        $rows = [];
        if ($data['total']) {
            $index = fopen($this->directorio($id).'/offsets.bin', 'rb');
            $file = fopen($this->directorio($id).'/rows.ndjson', 'rb');
            try {
                fseek($index, ($page - 1) * 8);
                $offset = unpack('Joffset', fread($index, 8))['offset'];
                fseek($file, $offset);
                while (count($rows) < self::POR_PAGINA && ($line = fgets($file)) !== false) {
                    $rows[] = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
                }
            } finally {
                fclose($index);
                fclose($file);
            }
        }
        unset($query['page'], $query['parcial']);
        $query['preview_id'] = $id;

        return new LengthAwarePaginator($rows, $data['total'], self::POR_PAGINA, $page, ['path' => $path ?: request()->url(), 'query' => $query]);
    }

    public function filas(string $id): Generator
    {
        $file = fopen($this->directorio($id).'/rows.ndjson', 'rb');
        if (! $file) {
            throw new RuntimeException('No se pudo leer el reporte.');
        }
        try {
            while (($line = fgets($file)) !== false) {
                yield json_decode($line, true, flags: JSON_THROW_ON_ERROR);
            }
        } finally {
            fclose($file);
        }
    }

    public function olvidar(string $id): void
    {
        if (! preg_match('/^[a-f0-9-]{36}$/iD', $id)) {
            return;
        }
        $dir = $this->directorio($id);
        foreach (['meta.json', 'rows.ndjson', 'offsets.bin'] as $file) {
            if (is_file($dir.'/'.$file)) {
                unlink($dir.'/'.$file);
            }
        }
        if (is_dir($dir)) {
            rmdir($dir);
        }
    }

    public function expirar(string $id): void
    {
        if ($data = $this->obtener($id)) {
            $data['expires'] = now()->timestamp - 1;
            $this->guardarMetadata($id, $data);
        }
    }

    public function limpiarExpirados(): int
    {
        $total = 0;
        foreach (glob(storage_path('app/private/report-previews/*/meta.json')) ?: [] as $path) {
            $id = basename(dirname($path));
            if (($data = $this->obtener($id)) && ! $this->vigente($data)) {
                $this->olvidar($id);
                $total++;
            }
        }
        foreach (glob(storage_path('app/private/report-exports/*.xlsx')) ?: [] as $path) {
            if (filemtime($path) < now()->subDay()->timestamp) {
                unlink($path);
            }
        }

        return $total;
    }

    private function directorio(string $id): string
    {
        return storage_path('app/private/report-previews/'.$id);
    }

    private function guardarMetadata(string $id, array $data): void
    {
        if (file_put_contents($this->directorio($id).'/meta.json', json_encode($data, JSON_THROW_ON_ERROR), LOCK_EX) === false) {
            throw new RuntimeException('No se pudo guardar la vista previa.');
        }
    }

    private function escribir($file, string $data): void
    {
        if (fwrite($file, $data) !== strlen($data)) {
            throw new RuntimeException('No se pudo completar el archivo del reporte.');
        }
    }

    private function registrarEnIndice(int $userId, string $id): void
    {
        $path = storage_path('app/private/report-previews/user-'.$userId.'.lock');
        $lock = fopen($path, 'c');
        try {
            flock($lock, LOCK_EX);
            $key = 'report_previews_indice:'.$userId;
            $ids = array_values(array_filter(Cache::get($key, []), fn ($old) => $this->vigente($this->obtener($old))));
            $ids[] = $id;
            while (count($ids) > self::MAX_POR_USUARIO) {
                $this->olvidar(array_shift($ids));
            }
            Cache::put($key, $ids, 86400);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
