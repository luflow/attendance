<?php

declare(strict_types=1);

namespace OCA\Attendance\Controller;

use OCA\Attendance\Service\PublicEventsService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\OpenAPI;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\DataDownloadResponse;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\Response;
use OCP\IRequest;

/**
 * The appointments organizers released for a public website, readable
 * without a login once the admin switched the feed on.
 *
 * @psalm-import-type AttendancePublicEvents from \OCA\Attendance\ResponseDefinitions
 */
class PublicEventsController extends Controller {
	/** A cancellation reaches the website within a minute. */
	private const CACHE_CONTROL = 'public, max-age=60';

	public function __construct(
		string $appName,
		IRequest $request,
		private PublicEventsService $publicEventsService,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * Upcoming appointments released for the public website
	 *
	 * Readable from any origin, so a website can load it straight from the
	 * visitor's browser. Times carry the offset of the zone the appointment was
	 * entered in; all-day appointments have bare dates, `end` being the last day.
	 *
	 * @param ?int $category Only appointments of this category
	 * @param int<1, 200> $limit At most this many appointments
	 * @param ?string $lang Language of the labels, e.g. `de`; the server default otherwise
	 * @return DataResponse<Http::STATUS_OK, AttendancePublicEvents, array{}>|DataResponse<Http::STATUS_NOT_FOUND, array{error: string}, array{}>
	 *
	 * 200: Appointments returned
	 * 404: The public feed is switched off
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 120, period: 60)]
	#[OpenAPI]
	public function index(?int $category = null, int $limit = 50, ?string $lang = null): DataResponse {
		if (!$this->publicEventsService->isEnabled()) {
			return $this->allowAnyOrigin(new DataResponse(['error' => 'Public events are not enabled'], Http::STATUS_NOT_FOUND));
		}

		$response = new DataResponse($this->publicEventsService->toJson(
			$this->publicEventsService->findEvents($category, $limit),
			$this->publicEventsService->language($lang),
		));
		$response->addHeader('Cache-Control', self::CACHE_CONTROL);

		return $this->allowAnyOrigin($response);
	}

	/**
	 * Upcoming appointments released for the public website, as an iCal feed
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 120, period: 60)]
	#[OpenAPI(OpenAPI::SCOPE_IGNORE)]
	public function ics(?int $category = null, int $limit = PublicEventsService::MAX_LIMIT, ?string $lang = null): Response {
		if (!$this->publicEventsService->isEnabled()) {
			return new DataResponse(['error' => 'Public events are not enabled'], Http::STATUS_NOT_FOUND);
		}

		$ics = $this->publicEventsService->toIcs(
			$this->publicEventsService->findEvents($category, $limit),
			$this->publicEventsService->language($lang),
		);

		$etag = '"' . md5($ics) . '"';
		if ($this->request->getHeader('If-None-Match') === $etag) {
			$response = new Response();
			$response->setStatus(Http::STATUS_NOT_MODIFIED);
			$response->addHeader('ETag', $etag);
			return $response;
		}

		$response = new DataDownloadResponse($ics, 'appointments.ics', 'text/calendar; charset=utf-8');
		$response->addHeader('Cache-Control', self::CACHE_CONTROL);
		$response->addHeader('ETag', $etag);
		$response->addHeader('Content-Disposition', 'inline; filename="appointments.ics"');
		$response->addHeader('X-Content-Type-Options', 'nosniff');

		return $response;
	}

	/**
	 * @template T of DataResponse
	 * @param T $response
	 * @return T
	 */
	private function allowAnyOrigin(DataResponse $response): DataResponse {
		// Nothing here needs a login, so no origin gains anything it could not fetch itself.
		$response->addHeader('Access-Control-Allow-Origin', '*');
		return $response;
	}
}
