<?php

namespace App;

use Automattic\WooCommerce\Client as wcClient;

class InventoryControlExecutor
{
    private const STORES_JSON_PATH = __DIR__ . '/../config/stores.json';

    public static function create(string $type): self
    {
        $inventoryFilePath = __DIR__ . '/../config/' . $type . '.csv';
        $storesJson = json_decode(file_get_contents(self::STORES_JSON_PATH), true);
        $stores = [];

        foreach ($storesJson as $key => $store) {
            $stores[$key] = new wcClient($store['url'], $store['api']['key'], $store['api']['secret'],
                [
                    'version' => 'wc/v3',
                    'timeout' => 60
                ]
            );
        }

        return new self(
            $inventoryFilePath,
            $stores
        );
    }

    /**
     * @param string $inventoryFilePath
     * @param wcClient[] $wcClients
     */
    public function __construct(
        private readonly string $inventoryFilePath,
        private readonly array $wcClients,
    ) {}

    public function execute(bool $returnCompleteList = false): void
    {
        if (!file_exists($this->inventoryFilePath)) {
            die("File not found: $this->inventoryFilePath" . PHP_EOL);
        }

        $output = [];

        if (($handle = fopen($this->inventoryFilePath, "r")) !== false) {
            $headers = fgetcsv($handle, 0, ";");

            $start = microtime(true);

            while (($row = fgetcsv($handle, 0, ";")) !== false) {
                $data = array_combine($headers, $row);

                if (str_starts_with($data['cikkszam'], 'S')) {
                    echo "Checking {$data['cikkszam']}..." . PHP_EOL;
                    $startSku = microtime(true);

                    $quantities = [
                        'source' => (int)$data['quantity_of_stock']
                    ];

                    $isMismatch = $returnCompleteList;

                    foreach ($this->wcClients as $key => $wcClient) {
                        try {
                            $response = $wcClient->get('products', ['sku' => $data['cikkszam']]);

                            if (!empty($response)) {
                                $quantities[$key] = $response[0]->stock_quantity;
                            }
                        } catch (\Exception $e) {
                            echo $data['cikkszam'] . ': ' . $e->getMessage() . PHP_EOL;
                            $quantities[$key] = 0;
                        }

                        if (array_key_exists($key, $quantities)) {
                            if ($quantities[$key] != $quantities['source']) {
                                $isMismatch = true;
                            }
                        }
                    }

                    if ($isMismatch) {
                        $output[$data['cikkszam']] = $quantities;
                    }

                    $endSku = microtime(true);
                    $durationSku = $endSku - $startSku;

                    echo "SKU Done in " . number_format($durationSku, 2) . " seconds" . PHP_EOL;
                }
            }

            fclose($handle);

            $end = microtime(true);
            $duration = $end - $start;

            echo "Inventory Control Done in " . number_format($duration, 2) . " seconds" . PHP_EOL;
        }

        $dir  = __DIR__ . '/../result';
        $file = $dir . '/results.json';

        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $json = json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        if (file_put_contents($file, $json) !== false) {
            echo "JSON saved to $file";
        } else {
            echo "Failed to save JSON";
        }
    }
}