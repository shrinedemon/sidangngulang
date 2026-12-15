<?php

declare(strict_types=1);

/**
 * Cron Job: Laporan Penjualan Harian ke Telegram
 * Jadwal disarankan: Setiap hari jam 17:00 WIB (0 17 * * *)
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden: CLI only.');
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/telegram.php';

date_default_timezone_set(TELEGRAM_TIMEZONE);

const TELEGRAM_API_BASE = 'https://api.telegram.org/bot';
const LOG_FILE_PATH = __DIR__ . '/../logs/error.log';
const CURL_TIMEOUT_SECONDS = 15;

/**
 * Mencatat pesan error ke logs/error.log
 */
function logCronError(string $message): void
{
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[{$timestamp}] [CRON_TELEGRAM] {$message}" . PHP_EOL;
    error_log($logEntry, 3, LOG_FILE_PATH);
}

/**
 * Mengambil ringkasan penjualan hari ini per metode pembayaran
 *
 * @return array{total_aplikasi: float, total_transaksi: int, per_metode: array<int, array{nama_metode: string, total: float}>}
 */
function getDailySalesSummary(PDO $db, string $date): array
{
    $summaryStmt = $db->prepare("
        SELECT
            COUNT(*) AS total_transaksi,
            COALESCE(SUM(p.total_harga), 0) AS total_aplikasi
        FROM penjualan p
        WHERE p.status = 'selesai'
          AND DATE(p.tanggal_penjualan) = ?
    ");
    $summaryStmt->execute([$date]);
    $summary = $summaryStmt->fetch(PDO::FETCH_ASSOC);

    $methodStmt = $db->prepare("
        SELECT
            m.nama_metode,
            COALESCE(SUM(p.total_harga), 0) AS total
        FROM metode_bayar m
        LEFT JOIN penjualan p
            ON p.id_metode_bayar = m.id_metode
            AND p.status = 'selesai'
            AND DATE(p.tanggal_penjualan) = ?
        WHERE m.is_aktif = 1
        GROUP BY m.id_metode, m.nama_metode
        ORDER BY m.id_metode ASC
    ");
    $methodStmt->execute([$date]);
    $perMetode = $methodStmt->fetchAll(PDO::FETCH_ASSOC);

    return [
        'total_aplikasi' => (float)($summary['total_aplikasi'] ?? 0),
        'total_transaksi' => (int)($summary['total_transaksi'] ?? 0),
        'per_metode' => array_map(
            static fn(array $row): array => [
                'nama_metode' => (string)$row['nama_metode'],
                'total' => (float)$row['total'],
            ],
            $perMetode
        ),
    ];
}

/**
 * Memformat angka rupiah tanpa desimal (contoh: 347.000)
 */
function formatNominal(float $amount): string
{
    return number_format($amount, 0, ',', '.');
}

/**
 * Menyusun teks pesan laporan untuk Telegram
 */
function buildReportMessage(array $data, string $date): string
{
    $formattedDate = date('d M Y', strtotime($date));
    $lines = [
        "📊 <b>Laporan SMANDAMART ({$formattedDate})</b>",
        'Aplikasi : ' . formatNominal($data['total_aplikasi']),
    ];

    foreach ($data['per_metode'] as $metode) {
        $nama = htmlspecialchars($metode['nama_metode'], ENT_QUOTES, 'UTF-8');
        $lines[] = "{$nama} : " . formatNominal($metode['total']);
    }

    $lines[] = '';
    $lines[] = 'Total Transaksi : ' . $data['total_transaksi'];

    return implode("\n", $lines);
}

/**
 * Mengirim pesan ke Telegram Bot API menggunakan cURL
 */
function sendTelegramMessage(string $token, string $chatId, string $message): void
{
    $url = TELEGRAM_API_BASE . urlencode($token) . '/sendMessage';
    $payload = http_build_query([
        'chat_id' => $chatId,
        'text' => $message,
        'parse_mode' => 'HTML',
    ]);

    $ch = curl_init($url);
    if ($ch === false) {
        throw new RuntimeException('Gagal menginisialisasi cURL.');
    }

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => CURL_TIMEOUT_SECONDS,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    $response = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        throw new RuntimeException("cURL error: {$curlError}");
    }

    $decoded = json_decode($response, true);
    if ($httpCode !== 200 || !is_array($decoded) || empty($decoded['ok'])) {
        throw new RuntimeException("Telegram API error (HTTP {$httpCode}): {$response}");
    }
}

/**
 * Entry point eksekusi cron
 */
function main(): int
{
    if (
        TELEGRAM_BOT_TOKEN === 'ISI_BOT_TOKEN_DARI_BOTFATHER' ||
        TELEGRAM_CHAT_ID === 'ISI_CHAT_ID_TUJUAN'
    ) {
        logCronError('Konfigurasi TELEGRAM_BOT_TOKEN atau TELEGRAM_CHAT_ID belum diisi.');
        fwrite(STDERR, "Konfigurasi Telegram belum diisi di config/telegram.php\n");
        return 1;
    }

    try {
        $db = (new Database())->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database mengembalikan null.');
        }

        $today = date('Y-m-d');
        $salesData = getDailySalesSummary($db, $today);
        $message = buildReportMessage($salesData, $today);

        sendTelegramMessage(TELEGRAM_BOT_TOKEN, TELEGRAM_CHAT_ID, $message);
        fwrite(STDOUT, "Laporan harian berhasil dikirim ke Telegram.\n");
        return 0;
    } catch (Throwable $e) {
        logCronError($e->getMessage());
        fwrite(STDERR, 'Gagal mengirim laporan: ' . $e->getMessage() . "\n");
        return 1;
    }
}

exit(main());
