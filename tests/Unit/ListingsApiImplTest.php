<?php

namespace Tests\Unit;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ServerException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use TenantCloud\RentlerSDK\Exceptions\Missing404Exception;
use TenantCloud\RentlerSDK\Fake\FakeListingsApi;
use TenantCloud\RentlerSDK\Listings\ListingsApiImpl;
use Tests\TestCase;

class ListingsApiImplTest extends TestCase
{
	public function testGetThrowsMissing404ExceptionWhenListingNotFound(): void
	{
		$api = $this->makeApi(new Response(404, [], '{"status":404,"title":"Not Found"}'));

		$this->expectException(Missing404Exception::class);

		$api->get(999999999999);
	}

	public function testGetRethrowsOtherErrors(): void
	{
		$api = $this->makeApi(new Response(500));

		$this->expectException(ServerException::class);

		$api->get(1);
	}

	public function testGetReturnsListing(): void
	{
		$api = $this->makeApi(new Response(200, [], json_encode(FakeListingsApi::SECOND_LISTING)));

		self::assertSame(
			FakeListingsApi::SECOND_LISTING['listingId'],
			$api->get(FakeListingsApi::SECOND_LISTING['listingId'])->getListingId()
		);
	}

	public function testFakeGetThrowsMissing404ExceptionForNotExistingListing(): void
	{
		$fakeListings = new FakeListingsApi($this->app->make(CacheRepository::class), $this->app->make(ConfigRepository::class));

		$this->expectException(Missing404Exception::class);

		$fakeListings->get(FakeListingsApi::NOT_EXISTING_LISTING_ID);
	}

	private function makeApi(Response $response): ListingsApiImpl
	{
		return new ListingsApiImpl(new Client([
			'handler' => HandlerStack::create(new MockHandler([$response])),
		]));
	}
}
