<?php

namespace App\Services;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logika kuitansi resmi (PDF, tanda tangan penanda tangan) yang dipakai
 * bersama oleh panel Admin, teknisi, dan halaman publik DKM.
 */
class ReceiptService
{
    /**
     * Bangun response unduhan PDF kuitansi 1 halaman A4.
     */
    public function buildPdfResponse(Order $order): Response
    {
        $order->loadMissing(['masjid', 'technician', 'spareparts', 'serviceItems']);

        $metodeText = $this->resolvePaymentMethodLabel($order->payment_method);
        $signatureData = $this->getSignatureData();
        $logoDataUri = $this->encodeImageToDataUri(public_path('images/posyantek.png'));
        $signatureDataUri = $this->encodeImageToDataUri($signatureData['signature_file_path']);

        $pdf = Pdf::loadView('admin.receipt-pdf', compact(
            'order',
            'metodeText',
            'signatureData',
            'logoDataUri',
            'signatureDataUri'
        ))->setPaper('a4', 'portrait');

        return $pdf->download('Kuitansi-'.$order->order_number.'.pdf');
    }

    /**
     * Terjemahkan kode metode pembayaran menjadi label yang mudah dibaca pada kuitansi.
     */
    public function resolvePaymentMethodLabel(?string $paymentMethod): string
    {
        return match ($paymentMethod) {
            'transfer' => 'Transfer Bank',
            'qris' => 'QRIS',
            'cash' => 'Tunai (Dititipkan via Teknisi)',
            default => 'Lunas',
        };
    }

    /**
     * Ambil pengaturan gambar tanda tangan & penanda tangan resmi kuitansi.
     *
     * @return array{signature_url: ?string, signature_file_path: ?string, has_uploaded_signature: bool, signer_role: string, signer_name: string}
     */
    public function getSignatureData(): array
    {
        $settings = $this->readSettings();
        $signerRole = trim((string) ($settings['signer_role'] ?? '')) ?: 'Pengelola Servis AC';
        $signerName = trim((string) ($settings['signer_name'] ?? '')) ?: 'Admin Operasional';
        $signaturePath = $settings['signature_path'] ?? null;

        if (is_string($signaturePath) && $signaturePath !== '' && Storage::disk('public')->exists($signaturePath)) {
            $version = Storage::disk('public')->lastModified($signaturePath);

            return [
                'signature_url' => asset('storage/'.$signaturePath).'?v='.$version,
                'signature_file_path' => Storage::disk('public')->path($signaturePath),
                'has_uploaded_signature' => true,
                'signer_role' => $signerRole,
                'signer_name' => $signerName,
            ];
        }

        $fallbackUrl = null;
        $fallbackFilePath = null;
        foreach (['ttd-admin.png', 'ttd-admin.webp', 'ttd-admin.jpg', 'ttd-admin.jpeg'] as $candidate) {
            $candidatePath = public_path('images/'.$candidate);
            if (file_exists($candidatePath)) {
                $fallbackUrl = asset('images/'.$candidate);
                $fallbackFilePath = $candidatePath;
                break;
            }
        }

        return [
            'signature_url' => $fallbackUrl,
            'signature_file_path' => $fallbackFilePath,
            'has_uploaded_signature' => false,
            'signer_role' => $signerRole,
            'signer_name' => $signerName,
        ];
    }

    /**
     * Simpan tanda tangan baru (opsional) beserta identitas penanda tangan.
     */
    public function updateSignature(?UploadedFile $signature, ?string $signerRole, ?string $signerName): void
    {
        $settings = $this->readSettings();

        if ($signature !== null) {
            $oldPath = $settings['signature_path'] ?? null;
            if (is_string($oldPath) && $oldPath !== '' && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }

            $settings['signature_path'] = $signature->storeAs('receipt', 'signature.'.$signature->extension(), 'public');
        }

        $settings['signer_role'] = trim((string) $signerRole) ?: 'Pengelola Servis AC';
        $settings['signer_name'] = trim((string) $signerName) ?: 'Admin Operasional';

        $this->writeSettings($settings);
    }

    /**
     * Hapus gambar tanda tangan yang diunggah.
     */
    public function destroySignature(): void
    {
        $settings = $this->readSettings();
        $oldPath = $settings['signature_path'] ?? null;

        if (is_string($oldPath) && $oldPath !== '' && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        $settings['signature_path'] = null;
        $this->writeSettings($settings);
    }

    /**
     * Ubah berkas gambar lokal menjadi data URI base64 agar ter-render keandalan penuh oleh DomPDF.
     */
    private function encodeImageToDataUri(?string $absolutePath): ?string
    {
        if (! is_string($absolutePath) || $absolutePath === '' || ! is_file($absolutePath)) {
            return null;
        }

        $extension = strtolower((string) pathinfo($absolutePath, PATHINFO_EXTENSION));

        if ($extension === 'webp' && function_exists('imagecreatefromwebp') && function_exists('imagepng')) {
            $image = @imagecreatefromwebp($absolutePath);
            if ($image !== false) {
                ob_start();
                imagealphablending($image, false);
                imagesavealpha($image, true);
                imagepng($image);
                $pngData = ob_get_clean();
                imagedestroy($image);

                if (is_string($pngData) && $pngData !== '') {
                    return 'data:image/png;base64,'.base64_encode($pngData);
                }
            }
        }

        $contents = @file_get_contents($absolutePath);
        if (! is_string($contents) || $contents === '') {
            return null;
        }

        $mime = match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            default => 'image/png',
        };

        return "data:{$mime};base64,".base64_encode($contents);
    }

    /**
     * Baca konfigurasi tanda tangan kuitansi dari storage publik.
     *
     * @return array<string, mixed>
     */
    private function readSettings(): array
    {
        if (! Storage::disk('public')->exists('receipt/settings.json')) {
            return [];
        }

        $decoded = json_decode((string) Storage::disk('public')->get('receipt/settings.json'), true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Tulis konfigurasi tanda tangan kuitansi ke storage publik.
     *
     * @param  array<string, mixed>  $settings
     */
    private function writeSettings(array $settings): void
    {
        Storage::disk('public')->put(
            'receipt/settings.json',
            json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );
    }
}
