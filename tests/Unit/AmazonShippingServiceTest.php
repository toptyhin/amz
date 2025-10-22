<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Services\AmazonShippingService;
use App\Data\AbstractOrder;
use App\Data\BuyerInterface;
use RuntimeException;

/**
 * Unit тесты для AmazonShippingService
 */
class AmazonShippingServiceTest extends TestCase
{

    /**
     * Тест: проверка структуры метода ship
     */
    public function testShipMethodExists(): void
    {
        $reflection = new \ReflectionClass(AmazonShippingService::class);
        $this->assertTrue($reflection->hasMethod('ship'));

        $method = $reflection->getMethod('ship');
        $this->assertTrue($method->isPublic());
        $this->assertEquals(2, $method->getNumberOfParameters());
    }

    /**
     * Тест: проверка что метод ship возвращает string
     */
    public function testShipMethodReturnType(): void
    {
        $reflection = new \ReflectionClass(AmazonShippingService::class);
        $method = $reflection->getMethod('ship');
        $returnType = $method->getReturnType();

        $this->assertNotNull($returnType);
        $this->assertEquals('string', $returnType->getName());
    }

    /**
     * Тест: проверка интерфейса
     */
    public function testImplementsShippingServiceInterface(): void
    {
        $reflection = new \ReflectionClass(AmazonShippingService::class);
        $interfaces = $reflection->getInterfaceNames();

        $this->assertContains('App\ShippingServiceInterface', $interfaces);
    }
}

