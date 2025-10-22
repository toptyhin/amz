<?php

namespace App\Services;

use App\ShippingServiceInterface;
use App\Data\AbstractOrder;
use App\Data\BuyerInterface;
use SellingPartnerApi\SellingPartnerApi;
use SellingPartnerApi\Enums\Endpoint;
use SellingPartnerApi\Seller\FBAOutboundV20200701\Dto\Address;
use SellingPartnerApi\Seller\FBAOutboundV20200701\Dto\CreateFulfillmentOrderItem;
use SellingPartnerApi\Seller\FBAOutboundV20200701\Dto\CreateFulfillmentOrderRequest;
use SellingPartnerApi\Seller\FBAOutboundV20200701\Dto\Money;
use SellingPartnerApi\Seller\FBAOutboundV20200701\Api as FBAOutboundApi;
use SellingPartnerApi\Seller\FBAOutboundV20200701\Dto\SubmitFulfillmentOrderStatusUpdateRequest;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use RuntimeException;

/**
 * Amazon FBA Shipping Service
 * Интегрируется с Amazon SP-API Fulfillment Outbound API
 * для создания заказов на выполнение через FBA
 */
class AmazonShippingService implements ShippingServiceInterface
{
    private SellingPartnerApi $api;
    private Logger $logger;
    private string $marketplaceId;
    private FBAOutboundApi $fulfillmentApi;
    /**
     * @throws RuntimeException
     */
    public function __construct()
    {
        // Загружаем переменные окружения
        $dotenv = \Dotenv\Dotenv::createImmutable(__DIR__ . '/../../');
        $dotenv->safeLoad();

        // Инициализируем logger
        $this->logger = new Logger('amazon-fba');
        $logLevel = $_ENV['LOG_LEVEL'] ?? 'INFO';
        $this->logger->pushHandler(new StreamHandler('php://stdout', constant(Logger::class . '::' . $logLevel)));

        // Валидация обязательных переменных окружения
        $requiredEnvVars = [
            'AMAZON_SP_CLIENT_ID',
            'AMAZON_SP_CLIENT_SECRET',
            'AMAZON_SP_REFRESH_TOKEN',
            'AMAZON_SP_REGION',
            'AMAZON_SP_MARKETPLACE_ID'
        ];

        foreach ($requiredEnvVars as $envVar) {
            if (empty($_ENV[$envVar])) {
                throw new RuntimeException("Отсутствует обязательная переменная окружения: {$envVar}");
            }
        }

        $this->marketplaceId = $_ENV['AMAZON_SP_MARKETPLACE_ID'];

        // Определяем режим работы (sandbox или production)
        $isSandbox = filter_var($_ENV['AMAZON_SP_SANDBOX'] ?? false, FILTER_VALIDATE_BOOLEAN);
        // Преобразуем строковое значение региона в Endpoint enum
        $region = strtoupper($_ENV['AMAZON_SP_REGION']);
        $endpoint = match ($region) {
            'NA' => $isSandbox ? Endpoint::NA_SANDBOX : Endpoint::NA,
            'EU' => $isSandbox ? Endpoint::EU_SANDBOX : Endpoint::EU,
            'FE' => $isSandbox ? Endpoint::FE_SANDBOX : Endpoint::FE,
            default => throw new RuntimeException("Неизвестный регион: {$_ENV['AMAZON_SP_REGION']}. Допустимые значения: NA, EU, FE")
        };

        try {
            $this->fulfillmentApi = new FBAOutboundApi(SellingPartnerApi::seller(
                clientId: $_ENV['AMAZON_SP_CLIENT_ID'],
                clientSecret: $_ENV['AMAZON_SP_CLIENT_SECRET'],
                refreshToken: $_ENV['AMAZON_SP_REFRESH_TOKEN'],
                endpoint: $endpoint
            ));

            $this->logger->info('Amazon SP-API клиент успешно инициализирован', [
                'region' => $_ENV['AMAZON_SP_REGION'],
                'marketplace_id' => $this->marketplaceId,
                'sandbox_mode' => $isSandbox,
                'endpoint' => $endpoint->value
            ]);
        } catch (\Exception $e) {
            $this->logger->error('Ошибка инициализации Amazon SP-API клиента', [
                'error' => $e->getMessage()
            ]);
            throw new RuntimeException('Не удалось инициализировать Amazon SP-API: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Отправляет команду в Amazon FBA для выполнения заказа
     * @param AbstractOrder $order Заказ для выполнения
     * @param BuyerInterface $buyer Информация о покупателе
     * @return string Tracking number для заказа
     * @throws RuntimeException В случае ошибки выполнения заказа
     */
    public function ship(AbstractOrder $order, BuyerInterface $buyer): string
    {
        $orderId = $order->getOrderId();
        $this->logger->info('Начало обработки заказа для отправки через FBA', [
            'order_id' => $orderId,
            'buyer_email' => $buyer->email ?? 'N/A'
        ]);

        try {
            // Загружаем данные заказа если еще не загружены
            if (empty($order->data)) {
                $order->load();
            }

            // Формируем адрес доставки из данных покупателя
            $address = $this->buildAddress($order, $buyer);

            // Формируем список товаров для выполнения
            $items = $this->buildFulfillmentItems($order);

            // Создаем уникальный ID заказа для Amazon FBA
            $sellerFulfillmentOrderId = 'FBA-' . $orderId . '-' . time();

            // Формируем запрос на создание заказа
            $request = new CreateFulfillmentOrderRequest(
                sellerFulfillmentOrderId: $sellerFulfillmentOrderId,
                displayableOrderId: (string)$orderId,
                displayableOrderDate: new \DateTime($order->data['order_date'] ?? 'now'),
                displayableOrderComment: $order->data['comments'] ?? 'Thank you for your order!',
                shippingSpeedCategory: 'Standard',
                destinationAddress: $address,
                items: $items,
                marketplaceId: $this->marketplaceId,
                fulfillmentAction: 'Ship',
                notificationEmails: $buyer->email ? [$buyer->email] : null
            );

            $this->logger->info('Отправка запроса createFulfillmentOrder в Amazon', [
                'seller_fulfillment_order_id' => $sellerFulfillmentOrderId
            ]);

            // Отправляем запрос в Amazon FBA
            $response = $this->fulfillmentApi->createFulfillmentOrder($request);

            $this->logger->info('Заказ успешно создан в Amazon FBA', [
                'seller_fulfillment_order_id' => $sellerFulfillmentOrderId,
                'http_status' => $response->status(),
            ]);


            $trackingNumber = $this->getSandboxTrackingNumber($sellerFulfillmentOrderId);

            $this->logger->info('Tracking number получен', [
                'order_id' => $orderId,
                'tracking_number' => $trackingNumber
            ]);

            return $trackingNumber;
        } catch (\SellingPartnerApi\Exception\ApiException $e) {
            $errorMessage = 'Amazon API Error: ' . $e->getMessage();
            $this->logger->error('Ошибка Amazon SP-API', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
                'response_body' => $e->getResponseBody()
            ]);
            throw new RuntimeException($errorMessage, $e->getCode(), $e);
        } catch (\Exception $e) {
            $this->logger->error('Неожиданная ошибка при обработке заказа', [
                'order_id' => $orderId,
                'error' => $e->getMessage()
            ]);
            throw new RuntimeException('Ошибка при создании FBA заказа: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Формирует объект адреса доставки
     */
    private function buildAddress(AbstractOrder $order, BuyerInterface $buyer): Address
    {
        $orderData = $order->data;

        // Парсим имя покупателя
        $buyerName = $orderData['buyer_name'] ?? $buyer->shop_username ?? 'Customer';

        return new Address(
            name: $buyerName,
            addressLine1: $orderData['shipping_street'] ?? $this->extractAddressLine($buyer->address ?? ''),
            stateOrRegion: $orderData['shipping_state'] ?? '',
            postalCode: $orderData['shipping_zip'] ?? '',
            countryCode: $orderData['shipping_country'] ?? $buyer->country_code ?? 'US',
            city: $orderData['shipping_city'] ?? '',
            phone: $buyer->phone ?? ''
        );
    }

    /**
     * Извлекает первую строку адреса из многострочного адреса
     */
    private function extractAddressLine(string $fullAddress): string
    {
        $lines = explode("\n", $fullAddress);
        // Возвращаем вторую строку (первая обычно имя)
        return trim($lines[1] ?? $lines[0] ?? '');
    }

    /**
     * Формирует список товаров для выполнения заказа
     * @return CreateFulfillmentOrderItem[]
     */
    private function buildFulfillmentItems(AbstractOrder $order): array
    {
        $items = [];
        $products = $order->data['products'] ?? [];

        if (empty($products)) {
            throw new RuntimeException('Заказ не содержит товаров');
        }

        foreach ($products as $index => $product) {
            $sku = $product['sku'] ?? $product['product_code'] ?? null;
            if (empty($sku)) {
                throw new RuntimeException("Отсутствует SKU для товара #{$index}");
            }

            $quantity = (int)($product['ammount'] ?? $product['quantity'] ?? 1);

            $items[] = new CreateFulfillmentOrderItem(
                sellerSku: $sku,
                sellerFulfillmentOrderItemId: (string)($product['order_product_id'] ?? $index),
                quantity: $quantity,
                perUnitDeclaredValue: new Money(
                    currencyCode: $order->data['currency'] ?? 'USD',
                    value: $product['buying_price'] ?? $product['original_price'] ?? '0.00'
                )
            );
        }

        $this->logger->debug('Сформирован список товаров для FBA', [
            'items_count' => count($items),
            'skus' => array_column($products, 'sku')
        ]);

        return $items;
    }

    /**
     * Получает tracking number для созданного заказа
     * Примечание: в sandbox вручную последовательно меняем статусы заказа на Planning, Processing и Complete
     * и получаем tracking number
     * @param string $sellerFulfillmentOrderId ID заказа
     * @return string Tracking number
     * @throws RuntimeException В случае ошибки получения tracking number
     */
    private function getSandboxTrackingNumber(string $sellerFulfillmentOrderId): string
    {
        try {
            # меняем статус заказа на Planning
            $planningResponse = $this->fulfillmentApi->submitFulfillmentOrderStatusUpdate(
                $sellerFulfillmentOrderId,
                new SubmitFulfillmentOrderStatusUpdateRequest(
                    fulfillmentOrderStatus: 'Planning',
                )
            );
            $this->logger->info('Статус заказа успешно изменен на Planning', [
                'seller_fulfillment_order_id' => $sellerFulfillmentOrderId,
                'http_status' => $planningResponse->status(),
            ]);

            # меняем статус заказа на Processing
            $processingResponse = $this->fulfillmentApi->submitFulfillmentOrderStatusUpdate(
                $sellerFulfillmentOrderId,
                new SubmitFulfillmentOrderStatusUpdateRequest(
                    fulfillmentOrderStatus: 'Processing',
                )
            );
            $this->logger->info('Статус заказа успешно изменен на Processing', [
                'seller_fulfillment_order_id' => $sellerFulfillmentOrderId,
                'http_status' => $processingResponse->status(),
            ]);
            $completeResponse = $this->fulfillmentApi->submitFulfillmentOrderStatusUpdate(
                $sellerFulfillmentOrderId,
                new SubmitFulfillmentOrderStatusUpdateRequest(
                    fulfillmentOrderStatus: 'Complete',
                )
            );
            $this->logger->info('Статус заказа успешно изменен на Complete', [
                'seller_fulfillment_order_id' => $sellerFulfillmentOrderId,
                'http_status' => $completeResponse->status(),
            ]);
            $orderInfoResponse = $this->fulfillmentApi->getFulfillmentOrder($sellerFulfillmentOrderId);
            $data = $orderInfoResponse->dto();
            if (!isset($data->payload->fulfillmentShipments[0])) {
                throw new RuntimeException('Отсутствуют данные о отправке');
            }
            $shipment = $data->payload->fulfillmentShipments[0];
            if (!isset($shipment->fulfillmentShipmentPackage[0])) {
                throw new RuntimeException('Отсутствуют данные о посылке');
            }
            $packageNumber = $shipment->fulfillmentShipmentPackage[0]->packageNumber;
            $trackingResponse = $this->fulfillmentApi->getPackageTrackingDetails($packageNumber);
            $trackingData = $trackingResponse->dto();
            if (!isset($trackingData->payload->trackingNumber)) {
                throw new RuntimeException('Отсутствуют данные о трекинге');
            }
            $trackingNumber = $trackingData->payload->trackingNumber;
            return $trackingNumber;
        } catch (\Exception $e) {
            // В случае ошибки получения tracking number, возвращаем ID заказа
            $this->logger->warning('Не удалось получить tracking number, используем order ID', [
                'seller_fulfillment_order_id' => $sellerFulfillmentOrderId,
                'error' => $e->getMessage()
            ]);
            return $sellerFulfillmentOrderId;
        }
    }
}
