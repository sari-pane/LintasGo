<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\PaymentAccount;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Membuat payload QRIS (format EMVCo / TLV) dari data rekening di database.
 * QR statis dirakit dari data merchant, lalu per pemesanan diubah menjadi QR DINAMIS:
 * nominal (tag 54) dan kode booking (tag 62-05) ditanam, CRC16 dihitung ulang.
 */
class QrisService
{
    public function buildStaticPayload(PaymentAccount $account): string
    {
        $merchantAccount = $this->tlv('00', 'ID.CO.QRIS.WWW')
            . $this->tlv('02', $account->account_number)
            . $this->tlv('03', 'UMI');

        $fields = [
            '00' => '01',                 // versi format payload
            '01' => '11',                 // 11 = QR statis
            '51' => $merchantAccount,     // identitas merchant domestik (NMID)
            '52' => '4131',               // kategori merchant: angkutan bus
            '53' => '360',                // mata uang IDR
            '58' => 'ID',                 // negara
            '59' => $this->cleanText($account->account_name, 25),
            '60' => $this->cleanText($account->merchant_city ?: 'JEMBER', 15),
        ];

        return $this->assemble($fields);
    }

    public function payloadForBooking(PaymentAccount $account, Booking $booking): string
    {
        $base = $account->qris_payload ?: $this->buildStaticPayload($account);

        return $this->toDynamicPayload($base, (float) $booking->total_amount, $booking->booking_code);
    }

    public function toDynamicPayload(string $payload, float $amount, ?string $reference = null): string
    {
        $fields = $this->parse($payload);
        unset($fields['63']);             // CRC lama dibuang, dihitung ulang di assemble()

        $fields['01'] = '12';             // 12 = QR dinamis
        $fields['54'] = $this->formatAmount($amount);

        if ($reference !== null && $reference !== '') {
            $additional = isset($fields['62']) ? $this->parse($fields['62']) : [];
            $additional['05'] = mb_substr($reference, 0, 25);
            $fields['62'] = $this->assemble($additional, false);
        }

        return $this->assemble($fields);
    }

    /** Struktur TLV benar dan checksum CRC16 cocok. */
    public function isValid(?string $payload): bool
    {
        $payload = preg_replace('/\s+/', '', (string) $payload);

        if (strlen($payload) < 20 || ! preg_match('/6304[0-9A-Fa-f]{4}$/', $payload)) {
            return false;
        }

        $body = substr($payload, 0, -4);
        if (strtoupper(substr($payload, -4)) !== $this->crc16($body)) {
            return false;
        }

        try {
            $fields = $this->parse($payload);
        } catch (InvalidArgumentException) {
            return false;
        }

        return ($fields['00'] ?? null) === '01' && isset($fields['01'], $fields['58']);
    }

    /** @return array<string, string> */
    protected function parse(string $payload): array
    {
        $fields = [];
        $position = 0;
        $total = strlen($payload);

        while ($position < $total) {
            if ($position + 4 > $total) {
                throw new InvalidArgumentException('Format TLV tidak lengkap.');
            }

            $tag = substr($payload, $position, 2);
            $lengthText = substr($payload, $position + 2, 2);

            if (! ctype_digit($tag) || ! ctype_digit($lengthText)) {
                throw new InvalidArgumentException('Tag atau panjang TLV tidak valid.');
            }

            $size = (int) $lengthText;
            $value = substr($payload, $position + 4, $size);

            if (strlen($value) !== $size) {
                throw new InvalidArgumentException('Panjang nilai TLV tidak sesuai.');
            }

            $fields[$tag] = $value;
            $position += 4 + $size;
        }

        return $fields;
    }

    /** @param array<string, string> $fields */
    protected function assemble(array $fields, bool $withCrc = true): string
    {
        ksort($fields, SORT_STRING);

        $body = '';
        foreach ($fields as $tag => $value) {
            $body .= $this->tlv((string) $tag, (string) $value);
        }

        if (! $withCrc) {
            return $body;
        }

        $body .= '6304';

        return $body . $this->crc16($body);
    }

    protected function tlv(string $tag, string $value): string
    {
        $length = strlen($value);

        if ($length > 99) {
            throw new InvalidArgumentException("Nilai tag {$tag} melebihi 99 karakter.");
        }

        return $tag . str_pad((string) $length, 2, '0', STR_PAD_LEFT) . $value;
    }

    /** CRC-16/CCITT-FALSE (polinomial 0x1021, awal 0xFFFF) sesuai standar EMVCo. */
    protected function crc16(string $data): string
    {
        $crc = 0xFFFF;

        for ($i = 0, $n = strlen($data); $i < $n; $i++) {
            $crc ^= ord($data[$i]) << 8;

            for ($bit = 0; $bit < 8; $bit++) {
                $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
                $crc &= 0xFFFF;
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }

    protected function formatAmount(float $amount): string
    {
        return floor($amount) == $amount
            ? (string) (int) $amount
            : number_format($amount, 2, '.', '');
    }

    protected function cleanText(string $text, int $maxLength): string
    {
        $clean = Str::upper(Str::ascii(trim($text)));

        return trim(mb_substr($clean, 0, $maxLength));
    }
}