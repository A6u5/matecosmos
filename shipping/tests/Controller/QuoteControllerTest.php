<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class QuoteControllerTest extends WebTestCase
{
    public function testHealth(): void
    {
        $client = static::createClient();
        $client->request('GET', '/health');

        $this->assertResponseIsSuccessful();
        $this->assertJsonStringEqualsJsonString('{"status":"ok"}', $client->getResponse()->getContent());
    }

    public function testQuoteReturnsCost(): void
    {
        $client = static::createClient();
        $client->request('POST', '/quote', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'postcode' => '2000',
            'subtotal' => 29900,
            'items_count' => 1,
        ]));

        $this->assertResponseIsSuccessful();
        $json = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame(5500, $json['data']['cost']);
        $this->assertSame('ARS', $json['data']['currency']);
    }

    public function testInvalidPostcodeReturns422(): void
    {
        $client = static::createClient();
        $client->request('POST', '/quote', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'postcode' => 'xx',
            'subtotal' => 1000,
            'items_count' => 1,
        ]));

        $this->assertResponseStatusCodeSame(422);
    }

    public function testMissingFieldsReturn422(): void
    {
        $client = static::createClient();
        $client->request('POST', '/quote', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode(['postcode' => '2000']));

        $this->assertResponseStatusCodeSame(422);
    }

    public function testNonJsonBodyReturns400(): void
    {
        $client = static::createClient();
        $client->request('POST', '/quote', [], [], [], 'hola');

        $this->assertResponseStatusCodeSame(400);
    }
}
