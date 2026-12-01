<?php

namespace App\Services\Sumber;

/** Hasil satu sumber untuk satu anak: ok (segar), stale (salinan lama), atau error. */
final class HasilSumber
{
    private function __construct(
        public readonly string $status,
        public readonly ?array $data,
        public readonly ?string $diambilPada,
        public readonly ?string $pesan,
    ) {
    }

    public static function ok(array $data, string $diambilPada): self
    {
        return new self('ok', $data, $diambilPada, null);
    }

    public static function stale(array $data, string $diambilPada): self
    {
        return new self('stale', $data, $diambilPada, null);
    }

    public static function error(string $pesan): self
    {
        return new self('error', null, null, $pesan);
    }

    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'data' => $this->data,
            'diambil_pada' => $this->diambilPada,
            'pesan' => $this->pesan,
        ];
    }
}