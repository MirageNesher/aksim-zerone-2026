<?php

namespace App\Services\Delivery;

use App\Models\Order;
use App\Models\Shipment;

interface DeliveryProviderInterface
{
    /**
     * @param  array<string, mixed>  $address
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    public function calculate(array $address, array $items = []): array;

    /**
     * @return array<string, mixed>
     */
    public function createShipment(Order $order): array;

    /**
     * @return array<string, mixed>
     */
    public function getStatus(string $trackingNumber): array;

    /**
     * @return array<string, mixed>
     */
    public function updateStatus(
        Shipment $shipment,
        string $status,
        ?string $description = null,
        ?string $location = null
    ): array;
}
