# Changelog

## Unreleased

### Documentation

- README: the PAM Native row of the requirements table says 1.53.1 to < 2.0.0, the range of
  `pam-native.plugin.json`. It said 1.46.0 to < 2.0.0, so a project on an older core read that the
  plugin was compatible and Composer and `pam` refused it (push-in/pam-team#147).

## 0.2.0 - 2026-12-09

### Changed

- Android: the plugin declares only `ACCESS_COARSE_LOCATION`. From 2027-01-27 Google Play wants a Play Console
  declaration from every app that requests `ACCESS_FINE_LOCATION`, and the plugin declared it for every app that
  installed it: an app that only needs approximate location no longer falls under that declaration.
- `LocationPosition::$precise`: whether the user allowed precise location (Android: `ACCESS_FINE_LOCATION`
  granted; iOS: full accuracy). `false` means an approximate area of a few kilometres.
- `Location::current()` and `watch()` take `?bool $highAccuracy = null`. Left out, the fix is as precise as the
  app may have: on Android, GPS when the app declares `ACCESS_FINE_LOCATION` and a balanced fix when it does not;
  on iOS, the best accuracy, as before.
- Android: `highAccuracy: true` without `ACCESS_FINE_LOCATION` in the app's manifest fails with
  `LocationError::Permission`, naming the line to add to `pam-native.json`, instead of quietly returning an
  approximate fix. On iOS it is never an error.
- The Android module has a standalone Gradle harness (`android/`) for compiling, linting and its JVM and
  instrumented tests; the instrumented tests no longer need the PAM Native activity.

### Upgrading

1. The plugin no longer declares `ACCESS_FINE_LOCATION`.
2. `highAccuracy` defaults to the app's manifest.
3. An app that wants GPS adds `android.permission.ACCESS_FINE_LOCATION` to `android.permissions` in its
   `pam-native.json`; on Google Play that needs the declaration from 2027-01-27.
4. `highAccuracy: true` without `ACCESS_FINE_LOCATION` is a configuration error on Android.

## 0.1.1 - 2026-11-17

- Android 7.0/7.1 support: the plugin declares minSdk 24 and every newer Android API it uses has a version check and fallback. Requires PAM Native 1.53.1 or later.

## 0.1.0 - 2026-10-28

- First release: moved out of the PAM Native core (1.46) with the same native module name and wire payloads. Kotlin/JVM and PHP contract tests come from the core.
