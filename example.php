<?php

/**
 * Пример использования Amazon FBA Shipping Service
 * 
 * Этот файл демонстрирует, как использовать AmazonShippingService
 * для отправки заказов через Amazon FBA
 */

require_once __DIR__ . '/vendor/autoload.php';

use App\Services\AmazonShippingService;
use App\Data\AbstractOrder;
use App\Data\BuyerInterface;

// Пример реализации AbstractOrder для тестирования
class TestOrder extends AbstractOrder
{
    protected function loadOrderData(int $id): array
    {
        // Загружаем данные из mock файла
        $mockFile = __DIR__ . '/mock/order.' . $id . '.json';
        
        if (file_exists($mockFile)) {
            $json = file_get_contents($mockFile);
            return json_decode($json, true);
        }
        
        throw new RuntimeException("Заказ #{$id} не найден");
    }
}

// Пример реализации BuyerInterface для тестирования
class TestBuyer implements BuyerInterface
{
    private array $data;

    public function __construct(int $buyerId)
    {
        // Загружаем данные покупателя из mock файла
        $mockFile = __DIR__ . '/mock/buyer.' . $buyerId . '.json';
        
        if (file_exists($mockFile)) {
            $json = file_get_contents($mockFile);
            $this->data = json_decode($json, true);
        } else {
            throw new RuntimeException("Покупатель #{$buyerId} не найден");
        }
    }

    public function __get($name)
    {
        return $this->data[$name] ?? null;
    }

    public function offsetExists($offset): bool
    {
        return isset($this->data[$offset]);
    }

    public function offsetGet($offset): mixed
    {
        return $this->data[$offset] ?? null;
    }

    public function offsetSet($offset, $value): void
    {
        $this->data[$offset] = $value;
    }

    public function offsetUnset($offset): void
    {
        unset($this->data[$offset]);
    }
}

// Основной код примера
try {
    echo "=== Amazon FBA Shipping Service - Пример использования ===\n\n";

    // Создаем экземпляр сервиса
    echo "1. Инициализация сервиса...\n";
    $shippingService = new AmazonShippingService();
    echo "   ✓ Сервис успешно инициализирован\n\n";

    // Загружаем данные заказа
    echo "2. Загрузка данных заказа #16400...\n";
    $order = new TestOrder(16400);
    $order->load();
    echo "   ✓ Заказ загружен\n";
    echo "   - ID заказа: " . $order->getOrderId() . "\n";
    echo "   - Товаров: " . count($order->data['products']) . "\n";
    echo "   - Сумма: $" . $order->data['final_price'] . "\n\n";

    // Загружаем данные покупателя
    echo "3. Загрузка данных покупателя #29664...\n";
    $buyer = new TestBuyer(29664);
    echo "   ✓ Покупатель загружен\n";
    echo "   - Email: " . $buyer->email . "\n";
    echo "   - Страна: " . $buyer->country_code . "\n\n";

    // Отправляем заказ в Amazon FBA
    echo "4. Отправка заказа в Amazon FBA...\n";
    
    $trackingNumber = $shippingService->ship($order, $buyer);
    
    echo "   ✓ Заказ успешно отправлен!\n\n";
    echo "=== РЕЗУЛЬТАТ ===\n";
    echo "Tracking Number: {$trackingNumber}\n\n";


} catch (RuntimeException $e) {
    echo "\n Ошибка при отправке заказа: " . $e->getMessage() . "\n";
    echo "\nПроверьте:\n";
    echo "1. Файл .env существует и содержит корректные credentials\n";
    echo "2. Amazon SP-API credentials действительны\n";
    echo "3. У вашего приложения есть необходимые разрешения (roles)\n";
    
    exit(1);
    
} catch (Exception $e) {
    echo "\n НЕОЖИДАННАЯ ОШИБКА: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}

