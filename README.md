<div align="center">

<picture>
  <source media="(prefers-color-scheme: dark)" srcset=".github/assets/banner-dark.svg">
  <img src=".github/assets/banner-light.svg" width="880" alt="pam-native-location: Current and last known position, throttled watches and the location services switch.">
</picture>

**Device location for PAM Native apps, written in PHP.**<br>
Current and last known position, throttled watches, the location services switch and typed failures.

[![Packagist](https://img.shields.io/packagist/v/pushinbr/pam-native-location?label=packagist&color=f53003)](https://packagist.org/packages/pushinbr/pam-native-location)
[![Latest release](https://img.shields.io/github/v/release/push-in/pam-native-location?label=release&color=e3a008)](https://github.com/push-in/pam-native-location/releases/latest)
![PHP 8.5](https://img.shields.io/badge/php-8.5-777bb4)
[![CI](https://img.shields.io/github/actions/workflow/status/push-in/pam-native-location/ci.yml?branch=main&label=ci)](https://github.com/push-in/pam-native-location/actions/workflows/ci.yml)
[![License](https://img.shields.io/github/license/push-in/pam-native-location?color=1f6feb)](LICENSE)

[Install](#install) · [Quick example](#quick-example) · [Platforms](#platform-support) · [Permissions](#requirements) · [Docs](#docs) · [Issues](https://github.com/push-in/pam-native-location/issues)

</div>

<a id="install"></a>
## <picture><img src=".github/assets/icons/terminal.svg" width="22" height="22" alt=""></picture> Install

Inside a PAM Native project, add only this capability:

```sh
pam composer require pushinbr/pam-native-location
pam doctor --fix
```

Requires `pushinbr/pam-native` 1.46 or newer (plugin hooks `WatchChannel` and `ActivityResultHost`). The plugin is discovered from Composer; no manual registration is needed. New to PAM? Create a project with `pam init my-app --template native` (see the [PAM Native overview](https://pamphp.com/native/overview/)).

<a id="quick-example"></a>
## <picture><img src=".github/assets/icons/code.svg" width="22" height="22" alt=""></picture> Quick example

```php
use Pam\Native\Location\Location;
use Pam\Native\Location\LocationError;
use Pam\Native\Location\LocationPosition;

Location::current(
    static function (LocationPosition $position): void {
        // $position->latitude, $position->longitude, $position->accuracy,
        // $position->precise (false: the user allowed only approximate location)
    },
    failure: static function (string $failure): void {
        $error = LocationError::fromFailure($failure); // Permission, Disabled, Unavailable, Timeout
    },
);
```

`Location::watch()` delivers continuous updates filtered by distance and interval until `Location::clearWatch()`; `Location::lastKnown()` reads the cached fix without turning on GPS; `servicesEnabled()`, `requestServices()` and `openSettings()` handle the location services switch.

<a id="platform-support"></a>
## <picture><img src=".github/assets/icons/grid.svg" width="22" height="22" alt=""></picture> Platform support

| Platform | Support | Notes |
| --- | --- | --- |
| Android | API 24+ | Play Services Location 21.4.0 (fused provider; `LocationManager` fallback without Play Services) |
| iOS | 15.0+ | CoreLocation |
| PAM Native | 1.46.0 to < 2.0.0 | From `pam-native.plugin.json`; PHP 8.5+ |

<a id="requirements"></a>
## <picture><img src=".github/assets/icons/shield.svg" width="22" height="22" alt=""></picture> Permissions and requirements

| Platform | Declared by the plugin |
| --- | --- |
| Android | `android.permission.ACCESS_COARSE_LOCATION` |
| iOS | `NSLocationWhenInUseUsageDescription` ("Use your location.") |

Native module: `location` (Android and iOS).

### Precise location

The plugin asks only for approximate location on Android. From 2027-01-27, Google Play wants a Play Console declaration from every app that requests `ACCESS_FINE_LOCATION`, explaining why approximate location is not enough. An app that only needs the city, the weather or the nearest store skips it.

An app that needs GPS precision (turn-by-turn, a delivery tracker) declares the permission in its `pam-native.json` and sends that declaration (see [Publishing your app](https://pamphp.com/native/app-store-submission/)):

```json
{
    "android": {
        "permissions": ["android.permission.ACCESS_FINE_LOCATION"]
    }
}
```

- `highAccuracy` left out (the default) asks for the most precise fix the app may have. On Android, that is GPS with `ACCESS_FINE_LOCATION` declared, and a balanced, network-based fix without it.
- `highAccuracy: true` on Android without `ACCESS_FINE_LOCATION` declared fails with `LocationError::Permission`, and the detail names the line to add. It is a build configuration error. On iOS it is never an error: there is no manifest declaration, and the user picks precise or approximate in the system dialog.
- `$position->precise` says whether the user allowed precise location: on Android, `ACCESS_FINE_LOCATION` granted; on iOS, full accuracy. With `false`, the position is an approximate area of a few kilometres (see `$position->accuracy`). A user who chose approximate is not an error.

<a id="upgrading"></a>
## <picture><img src=".github/assets/icons/layers.svg" width="22" height="22" alt=""></picture> Upgrading to 0.2

1. The plugin no longer declares `ACCESS_FINE_LOCATION`.
2. `highAccuracy` defaults to the app's manifest: GPS when the app declares `ACCESS_FINE_LOCATION`, a balanced fix when it does not.
3. An app that wants GPS adds `android.permission.ACCESS_FINE_LOCATION` to `android.permissions` in `pam-native.json`; on Google Play that needs the declaration from 2027-01-27.
4. `highAccuracy: true` without `ACCESS_FINE_LOCATION` is a configuration error (`LocationError::Permission`) on Android.

<a id="migrating-from-the-core"></a>
## <picture><img src=".github/assets/icons/layers.svg" width="22" height="22" alt=""></picture> Migrating from the core

Location moved out of the PAM Native core in 1.46: the core keeps only the base every app needs, and this feature ships as a plugin. The native module name and its wire payloads did not change.

The 1.46 core keeps the old class names (`Pam\Native\System\...` and the top-level value types) as deprecated aliases of this plugin's classes; they are removed in 1.47. Replace the imports with the `Pam\Native\Location\...` names above.

<a id="tests"></a>
## <picture><img src=".github/assets/icons/flask.svg" width="22" height="22" alt=""></picture> Tests

```bash
php tests/run.php            # after composer install
PAM_NATIVE_SRC=../pam-native/packages/native/src php tests/run.php
# Android: compile, lint, JVM tests; connectedDebugAndroidTest on an emulator
../pam-native/android/gradlew -p android -PpamNativeAndroid=../pam-native/android assembleDebug testDebugUnitTest lintDebug
```

<a id="docs"></a>
## <picture><img src=".github/assets/icons/book.svg" width="22" height="22" alt=""></picture> Docs

- [PAM Native overview](https://pamphp.com/native/overview/)
- [Changelog](CHANGELOG.md)
- [Report an issue](https://github.com/push-in/pam-native-location/issues)

<a id="pam-ecosystem"></a>
## <picture><img src=".github/assets/icons/plug.svg" width="22" height="22" alt=""></picture> Part of the PAM ecosystem

<p align="center"><picture>
  <source media="(prefers-color-scheme: dark)" srcset=".github/assets/pam-wordmark-dark.svg">
  <img src=".github/assets/pam-wordmark-light.svg" height="56" alt="PAM">
</picture></p>

PAM runs PHP natively on servers, desktops and phones. This repository is one piece of it.

| [**PAM**](https://github.com/push-in/pam) | [**PAM Desktop**](https://github.com/push-in/pam-desktop) | [**PAM Native**](https://github.com/push-in/pam-native) | [**Ecosystem**](https://github.com/push-in/pam#ecosystem) |
| --- | --- | --- | --- |
| the runtime and CLI | native desktop apps in PHP | native Android and iOS apps in PHP | every official package and plugin |

<sub>Docs: [pamphp.com](https://pamphp.com/introduction/) · [Issues](https://github.com/push-in/pam-native-location/issues)</sub>

<p align="center"><sub><a href="LICENSE">Apache License 2.0</a> · Made in Brazil by Pushin</sub></p>
