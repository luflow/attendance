<?php

declare(strict_types=1);

namespace OCA\Attendance\Tests\Unit\Controller;

use OCA\Attendance\Controller\PublicEventsController;
use OCA\Attendance\Service\PublicEventsService;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Response;
use OCP\IL10N;
use OCP\IRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class PublicEventsControllerTest extends TestCase {
	/** @var PublicEventsService&MockObject */
	private $service;
	/** @var IRequest&MockObject */
	private $request;
	private PublicEventsController $controller;

	protected function setUp(): void {
		$this->service = $this->createMock(PublicEventsService::class);
		$this->service->method('language')->willReturn($this->createMock(IL10N::class));
		$this->request = $this->createMock(IRequest::class);

		$this->controller = new PublicEventsController('attendance', $this->request, $this->service);
	}

	/**
	 * What the controller set itself: getHeaders() merges in server-wide ones,
	 * which needs a running server.
	 *
	 * @return array<string, string>
	 */
	private function headersOf(Response $response): array {
		return (new \ReflectionProperty(Response::class, 'headers'))->getValue($response);
	}

	public function testNothingIsHandedOutWhileTheFeedIsOff(): void {
		$this->service->method('isEnabled')->willReturn(false);
		$this->service->expects($this->never())->method('findEvents');

		$this->assertSame(Http::STATUS_NOT_FOUND, $this->controller->index()->getStatus());
		$this->assertSame(Http::STATUS_NOT_FOUND, $this->controller->ics()->getStatus());
	}

	public function testAWebsiteCanReadTheEventsFromAnyOrigin(): void {
		$this->service->method('isEnabled')->willReturn(true);
		$this->service->expects($this->once())->method('findEvents')->with(3, 5)->willReturn([]);
		$this->service->method('toJson')->willReturn(['events' => [], 'labels' => ['cancelled' => '', 'allDay' => '', 'empty' => '']]);

		$response = $this->controller->index(3, 5, 'de');
		$headers = $this->headersOf($response);

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame('*', $headers['Access-Control-Allow-Origin']);
		$this->assertStringContainsString('public', $headers['Cache-Control']);
	}

	public function testTheCalendarAnswersAnUnchangedPollWithoutABody(): void {
		$this->service->method('isEnabled')->willReturn(true);
		$this->service->method('findEvents')->willReturn([]);
		$this->service->method('toIcs')->willReturn("BEGIN:VCALENDAR\r\nEND:VCALENDAR\r\n");

		$first = $this->controller->ics();
		$this->assertSame(Http::STATUS_OK, $first->getStatus());
		$this->assertStringStartsWith('text/calendar', $this->headersOf($first)['Content-Type']);

		$this->request->method('getHeader')->with('If-None-Match')->willReturn($this->headersOf($first)['ETag']);
		$this->assertSame(Http::STATUS_NOT_MODIFIED, $this->controller->ics()->getStatus());
	}
}
