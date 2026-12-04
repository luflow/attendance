<?php

declare(strict_types=1);

namespace OCA\Attendance\Tests\Unit\Service;

use OCA\Attendance\Db\Appointment;
use OCA\Attendance\Db\AppointmentMapper;
use OCA\Attendance\Db\Category;
use OCA\Attendance\Db\CategoryMapper;
use OCA\Attendance\Service\ConfigService;
use OCA\Attendance\Service\IcalService;
use OCA\Attendance\Service\PublicEventsService;
use OCA\Attendance\Service\TimezoneService;
use OCP\Config\IUserConfig;
use OCP\IConfig;
use OCP\IDateTimeZone;
use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\L10N\IFactory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class PublicEventsServiceTest extends TestCase {
	/** @var AppointmentMapper&MockObject */
	private $appointmentMapper;
	/** @var IFactory&MockObject */
	private $l10nFactory;
	/** @var IConfig&MockObject */
	private $config;
	private PublicEventsService $service;

	protected function setUp(): void {
		$this->appointmentMapper = $this->createMock(AppointmentMapper::class);
		$this->l10nFactory = $this->createMock(IFactory::class);
		$this->config = $this->createMock(IConfig::class);

		$concert = new Category();
		$concert->setId(2);
		$concert->setName('Concert');
		$categoryMapper = $this->createMock(CategoryMapper::class);
		$categoryMapper->method('findAll')->willReturn([$concert]);

		$userConfig = $this->createMock(IUserConfig::class);
		$userConfig->method('getValueString')->willReturn('Europe/Berlin');

		$this->service = new PublicEventsService(
			$this->appointmentMapper,
			$categoryMapper,
			$this->createMock(ConfigService::class),
			new TimezoneService($userConfig, $this->createMock(IDateTimeZone::class)),
			$this->createMock(IcalService::class),
			$this->l10nFactory,
			$this->config,
			$this->createMock(IURLGenerator::class),
		);
	}

	private function appointment(): Appointment {
		$appointment = new Appointment();
		$appointment->setId(7);
		$appointment->setName('Christmas concert');
		$appointment->setDescription('Meet at 6 pm for the sound check');
		$appointment->setCreatedBy('alice');
		$appointment->setStartDatetime('2026-12-13 16:00:00');
		$appointment->setEndDatetime('2026-12-13 18:00:00');
		$appointment->setLocation('St. Mary');
		$appointment->setCategoryId(2);
		$appointment->setPublicDescription('Free entry');
		return $appointment;
	}

	/** @return array<string, mixed> */
	private function onlyEvent(Appointment $appointment): array {
		$l = $this->createMock(IL10N::class);
		$l->method('t')->willReturnArgument(0);

		$events = $this->service->toJson([$appointment], $l)['events'];
		$this->assertCount(1, $events);
		return $events[0];
	}

	public function testAnEventCarriesOnlyWhatTheWebsiteMaySee(): void {
		$this->assertSame([
			'id' => 7,
			'title' => 'Christmas concert',
			'start' => '2026-12-13T17:00:00+01:00',
			'end' => '2026-12-13T19:00:00+01:00',
			'allDay' => false,
			'timeZone' => 'Europe/Berlin',
			'location' => 'St. Mary',
			'category' => 'Concert',
			'description' => 'Free entry',
			'cancelled' => false,
		], $this->onlyEvent($this->appointment()));
	}

	public function testWholeDaysAreDatesEndingOnTheLastDay(): void {
		$appointment = $this->appointment();
		// Berlin midnights of Dec 24 up to the one after Dec 26.
		$appointment->setStartDatetime('2026-12-23 23:00:00');
		$appointment->setEndDatetime('2026-12-26 23:00:00');
		$appointment->setAllDay(true);

		$event = $this->onlyEvent($appointment);

		$this->assertTrue($event['allDay']);
		$this->assertSame('2026-12-24', $event['start']);
		$this->assertSame('2026-12-26', $event['end']);
	}

	public function testACancelledEventStaysListedWithoutItsReason(): void {
		$appointment = $this->appointment();
		$appointment->setCancelledAt('2026-12-01 10:00:00');
		$appointment->setCancelReason('Conductor is ill');

		$event = $this->onlyEvent($appointment);

		$this->assertTrue($event['cancelled']);
		$this->assertNotContains('Conductor is ill', $event);
	}

	public function testADeletedCategoryIsLeftOut(): void {
		$appointment = $this->appointment();
		$appointment->setCategoryId(99);

		$this->assertNull($this->onlyEvent($appointment)['category']);
	}

	public function testTheLimitStaysWithinBounds(): void {
		$this->appointmentMapper->expects($this->exactly(2))
			->method('findPublicUpcoming')
			->willReturnCallback(function (?int $categoryId, int $limit): array {
				$this->assertContains($limit, [1, PublicEventsService::MAX_LIMIT]);
				return [];
			});

		$this->service->findEvents(null, 0);
		$this->service->findEvents(null, 5000);
	}

	/**
	 * @return array<string, array{?string, string}>
	 */
	public static function languages(): array {
		return [
			'Nextcloud code' => ['de_DE', 'de_DE'],
			'web tag' => ['de-DE', 'de_DE'],
			'region the app has no file for' => ['en-US', 'en'],
			'unknown language' => ['xx', 'fr'],
			'none asked for' => [null, 'fr'],
		];
	}

	/**
	 * @dataProvider languages
	 */
	public function testTheLanguageAskedForElseTheServerDefault(?string $asked, string $expected): void {
		$this->l10nFactory->method('languageExists')
			->willReturnCallback(fn (string $app, string $lang): bool => in_array($lang, ['de', 'de_DE', 'en'], true));
		$this->config->method('getSystemValueString')->with('default_language', 'en')->willReturn('fr');
		$this->l10nFactory->expects($this->once())
			->method('get')
			->with('attendance', $expected)
			->willReturn($this->createMock(IL10N::class));

		$this->service->language($asked);
	}
}
