<?php

declare(strict_types=1);

namespace BlackCat\Marketplace\Telemetry;

final class MarketplaceMetrics
{
    /** @var array<string,array{metric:string,labels:array<string,string>,value:float}> */
    private array $counters = [];

    public function __construct(private readonly ?string $prometheusFile)
    {
    }

    /**
     * @param array<string,string> $labels
     */
    public function increment(string $metric, array $labels = [], float $amount = 1.0): void
    {
        $key = $metric . ':' . md5(json_encode($labels));
        if (!isset($this->counters[$key])) {
            $this->counters[$key] = [
                'metric' => $metric,
                'labels' => $labels,
                'value' => 0.0,
            ];
        }

        $this->counters[$key]['value'] += $amount;
        $this->flush();
    }

    /**
     * @param array<string,string> $labels
     */
    public function gauge(string $metric, array $labels, float $value): void
    {
        $key = $metric . ':' . md5(json_encode($labels));
        $this->counters[$key] = [
            'metric' => $metric,
            'labels' => $labels,
            'value' => $value,
        ];
        $this->flush();
    }

    private function flush(): void
    {
        if ($this->prometheusFile === null) {
            return;
        }

        $dir = dirname($this->prometheusFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $lines = [];
        foreach ($this->counters as $counter) {
            $labels = [];
            foreach ($counter['labels'] as $key => $value) {
                $labels[] = sprintf('%s="%s"', $key, addslashes($value));
            }
            $labelString = $labels ? '{' . implode(',', $labels) . '}' : '';
            $lines[] = sprintf('%s%s %.2f', $counter['metric'], $labelString, $counter['value']);
        }

        file_put_contents($this->prometheusFile, implode("\n", $lines));
    }
}
