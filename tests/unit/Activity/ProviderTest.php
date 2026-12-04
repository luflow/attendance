<?php

declare(strict_types=1);

namespace OCA\Attendance\Tests\Unit\Activity;

use OCA\Attendance\Activity\EventMessages;
use OCA\Attendance\Activity\Provider;
use OCA\Attendance\Service\PermissionService;
use OCP\Activity\Exceptions\UnknownActivityException;
use OCP\Activity\IEvent;
use OCP\Config\IUserConfig;
use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\IUserManager;
use OCP\L10N\IFactory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ProviderTest extends TestCase {
	/** @var IFactory|MockObject */
	private $l10nFactory;
	/** @var IURLGenerator|MockObject */
	private $urlGenerator;
	/** @var PermissionService|MockObject */
	private $permissionService;
	private Provider $provider;

	protected function setUp(): void {
		$this->l10nFactory = $this->createMock(IFactory::class);
		$this->urlGenerator = $this->createMock(IURLGenerator::class);
		$this->urlGenerator->method('imagePath')->willReturn('/img/attendance/app-dark.svg');
		$this->urlGenerator->method('getAbsoluteURL')->willReturnArgument(0);

		$l = $this->createMock(IL10N::class);
		$l->method('t')->willReturnCallback(
			static fn (string $text, array $params = []): string => vsprintf($text, $params),
		);
		$l->method('n')->willReturnCallback(
			static fn (string $one, string $many, int $count, array $params = []): string
				=> vsprintf($count === 1 ? $one : $many, $params),
		);
		$this->l10nFactory->method('get')->willReturn($l);

		$config = $this->createMock(IUserConfig::class);
		$config->method('getValueString')->willReturn('');

		$this->permissionService = $this->createMock(PermissionService::class);

		$this->provider = new Provider(
			$this->l10nFactory,
			$this->urlGenerator,
			new EventMessages($config, $this->createMock(IUserManager::class)),
			$this->permissionService,
		);
	}

	private function mockEvent(string $app, string $type, array $params, string $affectedUser = 'alice', string $subject = ''): IEvent|MockObject {
		$event = $this->createMock(IEvent::class);
		$event->method('getApp')->willReturn($app);
		$event->method('getType')->willReturn($type);
		$event->method('getSubject')->willReturn($subject);
		$event->method('getSubjectParameters')->willReturn($params);
		$event->method('getAffectedUser')->willReturn($affectedUser);
		$event->method('setParsedSubject')->willReturnSelf();
		$event->method('setParsedMessage')->willReturnSelf();
		$event->method('setIcon')->willReturnSelf();
		return $event;
	}

	private function aboutAppointment(IEvent|MockObject $event, int $id): void {
		$event->method('getObjectType')->willReturn('appointment');
		$event->method('getObjectId')->willReturn($id);
		$event->method('getLink')->willReturn('https://cloud.example/apps/attendance/appointment/' . $id);
	}

	public function testRendersCancelledEvent(): void {
		$event = $this->mockEvent('attendance', 'appointment_cancelled', [
			'name' => 'Rehearsal',
			'startDatetime' => '2030-08-01 18:00:00',
		]);
		$event->expects($this->once())
			->method('setParsedMessage')
			->with('It will not take place, so the time is yours again.')
			->willReturnSelf();

		$this->provider->parse('de', $event);
	}

	public function testRendersSeriesUpdatedEvent(): void {
		$event = $this->mockEvent('attendance', 'appointments_series_updated', [
			'count' => 3,
			'name' => 'Rehearsal',
			'changed' => ['location'],
		]);
		$event->expects($this->once())
			->method('setParsedSubject')
			->with('3 appointments changed in "Rehearsal"')
			->willReturnSelf();

		$this->provider->parse('de', $event);
	}

	public function testRendersAResponseWithItsComment(): void {
		$event = $this->mockEvent('attendance', 'responses', [
			'appointmentName' => 'Rehearsal',
			'actor' => 'bob',
			'subject' => 'bob',
			'from' => '',
			'to' => 'no',
			'comment' => 'On holiday',
		], 'alice', 'response_submitted');
		$this->permissionService->method('canSeeComments')->with('alice')->willReturn(true);
		$event->expects($this->once())->method('setParsedSubject')->with('bob answered No on "Rehearsal"')->willReturnSelf();
		$event->expects($this->once())->method('setParsedMessage')->with('On holiday')->willReturnSelf();

		$this->provider->parse('de', $event);
	}

	public function testHidesTheCommentFromReadersWhoMayNotSeeComments(): void {
		$event = $this->mockEvent('attendance', 'responses', [
			'appointmentName' => 'Rehearsal',
			'actor' => 'bob',
			'subject' => 'bob',
			'to' => 'no',
			'comment' => 'On holiday',
		], 'alice', 'response_submitted');
		$this->permissionService->method('canSeeComments')->with('alice')->willReturn(false);
		$event->expects($this->once())->method('setParsedMessage')->with('')->willReturnSelf();

		$this->provider->parse('de', $event);
	}

	public function testLinksTheAppointmentNameOfAResponse(): void {
		$event = $this->mockEvent('attendance', 'responses', [
			'appointmentName' => 'Rehearsal',
			'actor' => 'bob',
			'subject' => 'bob',
			'to' => 'no',
		], 'alice', 'response_submitted');
		$this->aboutAppointment($event, 42);
		$event->expects($this->once())->method('setParsedSubject')->with('bob answered No on "Rehearsal"')->willReturnSelf();
		$event->expects($this->once())
			->method('setRichSubject')
			->with('bob answered No on "{appointment}"', $this->identicalTo([
				'appointment' => [
					'type' => 'highlight',
					'id' => '42',
					'name' => 'Rehearsal',
					'link' => 'https://cloud.example/apps/attendance/appointment/42',
				],
			]));

		$this->provider->parse('de', $event);
	}

	public function testLinksTheAppointmentNameOfACancellation(): void {
		$event = $this->mockEvent('attendance', 'appointment_cancelled', [
			'name' => 'Rehearsal',
			'startDatetime' => '2030-08-01 18:00:00',
		]);
		$this->aboutAppointment($event, 42);
		$event->expects($this->once())
			->method('setRichSubject')
			->with($this->stringStartsWith('Appointment cancelled: {appointment} on '), $this->anything());

		$this->provider->parse('de', $event);
	}

	public function testLeavesASeriesUnlinked(): void {
		$event = $this->mockEvent('attendance', 'appointments_series_updated', [
			'count' => 3,
			'name' => 'Rehearsal',
			'changed' => ['location'],
		]);
		$event->method('getObjectType')->willReturn('appointment_bulk');
		$event->method('getLink')->willReturn('https://cloud.example/apps/attendance/');
		$event->expects($this->never())->method('setRichSubject');

		$this->provider->parse('de', $event);
	}

	public function testKeepsThePlainSubjectWhenANameCarriesBraces(): void {
		$event = $this->mockEvent('attendance', 'responses', [
			'appointmentName' => 'Rehearsal',
			'actor' => '{bob}',
			'subject' => '{bob}',
			'to' => 'no',
		], 'alice', 'response_submitted');
		$this->aboutAppointment($event, 42);
		$event->expects($this->once())->method('setParsedSubject')->with('{bob} answered No on "Rehearsal"')->willReturnSelf();
		$event->expects($this->never())->method('setRichSubject');

		$this->provider->parse('de', $event);
	}

	public function testThrowsForUnknownType(): void {
		$event = $this->mockEvent('attendance', 'appointment_reminder', []);

		$this->expectException(UnknownActivityException::class);
		$this->provider->parse('de', $event);
	}

	public function testThrowsForOtherApps(): void {
		$event = $this->mockEvent('files', 'appointment_cancelled', []);

		$this->expectException(UnknownActivityException::class);
		$this->provider->parse('de', $event);
	}
}
