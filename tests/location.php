<?php

declare(strict_types=1);

use Pam\Native\Internal\Runtime;
use Pam\Native\Internal\Wire;
use Pam\Native\Location\LocationError;
use Pam\Native\Location\LocationPosition;
use Pam\Native\Location\LocationServicesResult;
use Pam\Native\ModuleResultStatus;
use Pam\Native\Location\Location;

// Location 1.35.0: last known position, the location services switch and typed failures.

$assert(
    LocationError::Permission->value === 1
        && LocationError::Disabled->value === 2
        && LocationError::Unavailable->value === 3
        && LocationError::Timeout->value === 4
        && LocationServicesResult::Enabled->value === 1
        && LocationServicesResult::Denied->value === 2
        && LocationServicesResult::Unavailable->value === 3,
    'Location enums must be sequential integers starting at 1.',
);

$failureCodes = [
    'permission: Location permission is required' => LocationError::Permission,
    'disabled: No enabled location provider' => LocationError::Disabled,
    'timeout: Timed out while obtaining location' => LocationError::Timeout,
    'unavailable: No last known location' => LocationError::Unavailable,
    // Runtimes before 1.35.0 sent bare English messages.
    'Location permission is required' => LocationError::Permission,
    'No enabled location provider' => LocationError::Disabled,
    'Timed out while obtaining location' => LocationError::Timeout,
    'Location request timed out.' => LocationError::Timeout,
    'kCLErrorDomain error 0' => LocationError::Unavailable,
    '' => LocationError::Unavailable,
];
foreach ($failureCodes as $failure => $expected) {
    $assert(
        LocationError::fromFailure((string) $failure) === $expected,
        "LocationError::fromFailure('{$failure}') must be {$expected->name}.",
    );
}
$assert(
    LocationError::detail('permission: Location permission is required') === 'Location permission is required'
        && LocationError::detail('No enabled location provider') === 'No enabled location provider'
        && LocationError::Disabled->code() === 'disabled'
        && LocationError::Timeout->failure('Timed out') === 'timeout: Timed out',
    'LocationError must strip and build the "<code>: <detail>" failure contract.',
);

$lastKnown = null;
$lastKnownRequest = Location::lastKnown(static function (LocationPosition $position) use (&$lastKnown): void {
    $lastKnown = $position;
});
$lastKnownCall = TestDiagnostics::$moduleCall;
$assert(
    $lastKnownCall !== null
        && $lastKnownCall['requestId'] === $lastKnownRequest
        && $lastKnownCall['module'] === 'location'
        && $lastKnownCall['method'] === 'lastKnown',
    'Location::lastKnown must emit its native module call.',
);
Runtime::dispatchModuleResult(
    $lastKnownRequest,
    ModuleResultStatus::Success->value,
    Wire::map(['latitude' => -22.9, 'longitude' => -43.2, 'accuracy' => 30.0, 'timestamp' => 1_785_000_000_000]),
);
$assert(
    $lastKnown instanceof LocationPosition && $lastKnown->latitude === -22.9 && $lastKnown->accuracy === 30.0,
    'Location::lastKnown must decode the native position.',
);
$lastKnownFailure = null;
Location::lastKnown(
    static function (LocationPosition $_): void {
        throw new RuntimeException('A missing last known position must not resolve.');
    },
    static function (string $message) use (&$lastKnownFailure): void {
        $lastKnownFailure = $message;
    },
);
Runtime::dispatchModuleResult(
    TestDiagnostics::$moduleCall['requestId'],
    ModuleResultStatus::Failure->value,
    'unavailable: No last known location',
);
$assert(
    $lastKnownFailure !== null && LocationError::fromFailure($lastKnownFailure) === LocationError::Unavailable,
    'Location::lastKnown failures must reach the failure callback with their code.',
);

$enabled = null;
Location::servicesEnabled(static function (bool $value) use (&$enabled): void {
    $enabled = $value;
});
$servicesCall = TestDiagnostics::$moduleCall;
$assert(
    $servicesCall['module'] === 'location' && $servicesCall['method'] === 'servicesEnabled',
    'Location::servicesEnabled must emit its native module call.',
);
Runtime::dispatchModuleResult($servicesCall['requestId'], ModuleResultStatus::Success->value, Wire::map(['enabled' => false]));
$assert($enabled === false, 'Location::servicesEnabled must decode the switch state.');
Location::servicesEnabled(static function (bool $value) use (&$enabled): void {
    $enabled = $value;
});
Runtime::dispatchModuleResult(TestDiagnostics::$moduleCall['requestId'], ModuleResultStatus::Failure->value, 'unavailable: x');
$assert($enabled === false, 'A failed services check must report the services as off.');

$servicesResults = [];
foreach ([1 => LocationServicesResult::Enabled, 2 => LocationServicesResult::Denied, 3 => LocationServicesResult::Unavailable, 9 => LocationServicesResult::Unavailable] as $wire => $expected) {
    Location::requestServices(static function (LocationServicesResult $result) use (&$servicesResults): void {
        $servicesResults[] = $result;
    });
    $requestCall = TestDiagnostics::$moduleCall;
    $assert(
        $requestCall['module'] === 'location' && $requestCall['method'] === 'requestServices',
        'Location::requestServices must emit its native module call.',
    );
    Runtime::dispatchModuleResult($requestCall['requestId'], ModuleResultStatus::Success->value, Wire::map(['result' => $wire]));
    $assert(end($servicesResults) === $expected, "requestServices result {$wire} must be {$expected->name}.");
}
Location::requestServices(static function (LocationServicesResult $result) use (&$servicesResults): void {
    $servicesResults[] = $result;
});
Runtime::dispatchModuleResult(TestDiagnostics::$moduleCall['requestId'], ModuleResultStatus::Failure->value, 'unavailable: No activity');
$assert(end($servicesResults) === LocationServicesResult::Unavailable, 'A failed requestServices must resolve Unavailable.');

$opened = null;
Location::openSettings(static function (bool $value) use (&$opened): void {
    $opened = $value;
});
$settingsCall = TestDiagnostics::$moduleCall;
$assert(
    $settingsCall['module'] === 'location' && $settingsCall['method'] === 'openSettings',
    'Location::openSettings must emit its native module call.',
);
Runtime::dispatchModuleResult($settingsCall['requestId'], ModuleResultStatus::Success->value, Wire::map(['opened' => true]));
$assert($opened === true, 'Location::openSettings must report whether the screen opened.');
Location::openSettings();
Runtime::dispatchModuleResult(TestDiagnostics::$moduleCall['requestId'], ModuleResultStatus::Failure->value, 'unavailable: x');

// 0.2.0: approximate location by default. The plugin declares only ACCESS_COARSE_LOCATION;
// an app that wants precision declares ACCESS_FINE_LOCATION in its own pam-native.json.
$plugin = json_decode((string) file_get_contents(dirname(__DIR__).'/pam-native.plugin.json'), true, 512, JSON_THROW_ON_ERROR);
$assert(
    $plugin['android']['permissions'] === ['android.permission.ACCESS_COARSE_LOCATION'],
    'The plugin must declare only ACCESS_COARSE_LOCATION, so apps that need no precision skip Play\'s declaration.',
);
$approximate = null;
Location::current(static function (LocationPosition $position) use (&$approximate): void {
    $approximate = $position;
}, highAccuracy: false);
Runtime::dispatchModuleResult(
    TestDiagnostics::$moduleCall['requestId'],
    ModuleResultStatus::Success->value,
    Wire::map(['latitude' => -23.55, 'longitude' => -46.63, 'accuracy' => 2_000.0, 'timestamp' => 1_785_000_000_000, 'precise' => false]),
);
$assert(
    $approximate instanceof LocationPosition && $approximate->precise === false && $approximate->accuracy === 2_000.0,
    'A position from an approximate-only grant must carry precise: false.',
);
$exact = null;
Location::lastKnown(static function (LocationPosition $position) use (&$exact): void {
    $exact = $position;
});
Runtime::dispatchModuleResult(
    TestDiagnostics::$moduleCall['requestId'],
    ModuleResultStatus::Success->value,
    Wire::map(['latitude' => -23.55, 'longitude' => -46.63, 'accuracy' => 5.0, 'timestamp' => 1_785_000_000_000, 'precise' => true]),
);
$assert($exact instanceof LocationPosition && $exact->precise === true, 'A precise grant must carry precise: true.');
$assert(
    (new LocationPosition(1.0, 2.0, 3.0, 0.0, 0.0, 0.0, 0))->precise === true,
    'A position built without precise (code written for 0.1) stays precise, as every 0.1 position was.',
);
$configurationFailure = null;
Location::current(
    static function (LocationPosition $_): void {
        throw new RuntimeException('highAccuracy without ACCESS_FINE_LOCATION in the manifest must not resolve.');
    },
    highAccuracy: true,
    failure: static function (string $message) use (&$configurationFailure): void {
        $configurationFailure = $message;
    },
);
Runtime::dispatchModuleResult(
    TestDiagnostics::$moduleCall['requestId'],
    ModuleResultStatus::Failure->value,
    'permission: highAccuracy needs android.permission.ACCESS_FINE_LOCATION: add it to "android.permissions" in pam-native.json',
);
$assert(
    $configurationFailure !== null
        && LocationError::fromFailure($configurationFailure) === LocationError::Permission
        && str_contains(LocationError::detail($configurationFailure), '"android.permissions" in pam-native.json'),
    'highAccuracy without ACCESS_FINE_LOCATION in the manifest must fail as Permission, naming the missing line.',
);

// Without a choice, highAccuracy stays out of the payload: the host asks for what the app's
// manifest allows (GPS with ACCESS_FINE_LOCATION declared, a balanced fix without it).
// 0.1 always sent true, which an app on the plugin's COARSE-only manifest cannot get.
$sentAccuracy = static function (): array {
    $payload = Wire::decodeMap(TestDiagnostics::$moduleCall['payload']);

    return [array_key_exists('highAccuracy', $payload), $payload['highAccuracy'] ?? null];
};
Location::current(static function (LocationPosition $_): void {
});
$assert($sentAccuracy() === [false, null], 'current() without highAccuracy must leave it out of the payload.');
Location::watch(static function (LocationPosition $_): void {
});
$assert($sentAccuracy() === [false, null], 'watch() without highAccuracy must leave it out of the payload.');
foreach ([true, false] as $choice) {
    Location::current(static function (LocationPosition $_): void {
    }, highAccuracy: $choice);
    $assert($sentAccuracy() === [true, $choice], 'current() must send an explicit highAccuracy.');
    Location::watch(static function (LocationPosition $_): void {
    }, $choice);
    $assert($sentAccuracy() === [true, $choice], 'watch() must send an explicit (positional) highAccuracy.');
}

echo "LOCATION_OK lastKnown servicesEnabled requestServices openSettings typed-errors approximate-default\n";
