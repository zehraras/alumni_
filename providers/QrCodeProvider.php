<?php
/**
 * QR Code Provider (Provider Layer)
 * Integrates QRServer external API to generate verifiable Digital Alumni ID Card QR codes.
 */
class QrCodeProvider {
    /**
     * Build external QRServer API image URL for the given payload.
     */
    public function getQrImageUrl(string $payload, int $size = 160): string {
        return sprintf(
            'https://api.qrserver.com/v1/create-qr-code/?size=%dx%d&margin=8&data=%s',
            $size,
            $size,
            urlencode($payload)
        );
    }

    public function getProviderInfo(): array {
        return [
            'provider' => 'QRServer API (api.qrserver.com)',
            'endpoint' => 'https://api.qrserver.com/v1/create-qr-code/',
        ];
    }
}
