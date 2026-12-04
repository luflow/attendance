<?php

declare(strict_types=1);

namespace OCA\Attendance\Controller\Traits;

use OCP\AppFramework\Http;
use OCP\AppFramework\Http\DataDownloadResponse;
use OCP\AppFramework\Http\Response;

/**
 * An iCal feed answer for calendar apps that poll: an unchanged feed gets a
 * 304 without a body.
 */
trait IcsResponseTrait {
	private function icsResponse(string $ics, string $filename, string $cacheControl): Response {
		$etag = '"' . md5($ics) . '"';
		if ($this->request->getHeader('If-None-Match') === $etag) {
			$response = new Response();
			$response->setStatus(Http::STATUS_NOT_MODIFIED);
		} else {
			$response = new DataDownloadResponse($ics, $filename, 'text/calendar; charset=utf-8');
			$response->addHeader('Content-Disposition', 'inline; filename="' . $filename . '"');
			$response->addHeader('X-Content-Type-Options', 'nosniff');
		}
		$response->addHeader('Cache-Control', $cacheControl);
		$response->addHeader('ETag', $etag);

		return $response;
	}
}
