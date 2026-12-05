<?php

namespace App\Libs;

use DOMDocument;
class MyGpx {
	public static function validate($xml, $version = '1.1') {
		libxml_use_internal_errors(true);
		$errors = collect([]);
		$dom = new DOMDocument();
		$dom->loadXML($xml);
		$schemaPath = resource_path('gpx/gpx-v' . $version .  '.xsd');

		if ($dom->schemaValidate($schemaPath)) {
			return true;
		} else {
			foreach (libxml_get_errors() as $error) {
				$errors.push("Zeile {$error->line}: {$error->message}");
			}
			libxml_clear_errors();
			return $errors;
		}
	}

	public static function sanitize($xml, $version = '1/1') {
		libxml_use_internal_errors(true);

		$dom = new DOMDocument();
		$dom->loadXML($xml);

		// XPath nutzen, um alle <time>-Tags direkt unter <rte> zu finden
		$xpath = new DOMXPath($dom);
		$xpath->registerNamespace('gpx', 'http://www.topografix.com/GPX/' . $version);

		$invalidTimes = $xpath->query('//gpx:rte/gpx:time');
		foreach ($invalidTimes as $timeNode) {
			// Optional: Wert vorher auslesen, falls du ihn in PHP noch brauchst
			// $routeTimestamp = $timeNode->nodeValue;

			$timeNode->parentNode->removeChild($timeNode);
		}

		// Jetzt validieren
		if ($dom->schemaValidate(__DIR__ . '/gpx-v1.1.xsd')) {
			echo "GPX ist (nach Navionics-Bereinigung) gültig!";
		} else {
			foreach (libxml_get_errors() as $error) {
				echo "Zeile {$error->line}: {$error->message}";
			}
			libxml_clear_errors();
		}

		return $dom;
	}
}
