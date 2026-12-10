<?php
namespace App\Services;
use Endroid\QrCode\Matrix\MatrixInterface;
use Endroid\QrCode\Writer\Result\ResultInterface;

final class RenderedQr implements ResultInterface
{
    public function __construct(private MatrixInterface $matrix, private string $bytes, private string $mime) {}
    public function getMatrix(): MatrixInterface { return $this->matrix; }
    public function getString(): string { return $this->bytes; }
    public function getMimeType(): string { return $this->mime; }
    public function getDataUri(): string { return 'data:'.$this->mime.';base64,'.base64_encode($this->bytes); }
    public function saveToFile(string $path): void { if (file_put_contents($path,$this->bytes)===false) throw new \RuntimeException('Impossible de sauvegarder le QR.'); }
}
