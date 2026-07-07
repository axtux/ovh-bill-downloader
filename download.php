<?php

require __DIR__ . '/vendor/autoload.php';

use Dotenv\Dotenv;
use Ovh\Api;

// Load .env
$dotenv = Dotenv::createImmutable(__DIR__);
$dotenv->load();

$applicationKey    = $_ENV['OVH_APP_KEY'];
$applicationSecret = $_ENV['OVH_APP_SECRET'];
$consumerKey       = $_ENV['OVH_APP_CONSUMER_KEY'];

$ovh = new \Ovh\Api($applicationKey, $applicationSecret, 'ovh-eu', $consumerKey);

$downloadDir = __DIR__ . '/bills/' . date('Y-m');
if (!is_dir($downloadDir)) {
    mkdir($downloadDir, 0755, true);
}

echo "Fetching OVH bills...\n";

try {
    // Get list of bills
    $bills = $ovh->get('/me/bill', [
        'date.from' => date('Y-m-d', strtotime('-1 month')), // adjust as needed
    ]);

    $downloaded = 0;

    foreach ($bills as $billId) {
        // Get bill details
        $bill = $ovh->get("/me/bill/{$billId}");

        $filename = date('Y-m-d', strtotime($bill['date'])) . '_' . $billId . '.pdf';
        $filePath = $downloadDir . '/' . $filename;

        // Skip if already downloaded
        if (file_exists($filePath)) {
            echo "[x] Already downloaded: {$filename}\n";
            continue;
        }

        // Download PDF using dedicated endpoint
        $pdfContent = file_get_contents($bill['pdfUrl']);
        file_put_contents($filePath, $pdfContent);
        echo "[x] Downloaded: {$filename} (" . round(strlen($pdfContent)/1024, 2) . " KB)\n";
        $downloaded++;
    }

    echo "\nDone! {$downloaded} new bills downloaded to {$downloadDir}\n";

} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    if (method_exists($e, 'getResponse')) {
        echo $e->getResponse()->getBody();
    }
}
