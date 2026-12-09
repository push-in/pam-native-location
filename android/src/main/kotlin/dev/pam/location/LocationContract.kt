package dev.pam.location

import android.app.Activity
import com.google.android.gms.location.Priority

/**
 * Why a location call failed, sent to PHP as "<code>: <detail>" (1.35.0).
 * Order and codes match `Pam\Native\LocationError` (1..4); iOS sends the same codes.
 */
internal enum class LocationFailure(val code: String) {
    PERMISSION("permission"),
    DISABLED("disabled"),
    UNAVAILABLE("unavailable"),
    TIMEOUT("timeout"),
    ;

    fun payload(detail: String): ByteArray = "$code: $detail".toByteArray()
}

internal class LocationException(val failure: LocationFailure, message: String) : Exception(message)

internal fun locationFailurePayload(error: Throwable): ByteArray {
    val failure = when (error) {
        is LocationException -> error.failure
        is SecurityException -> LocationFailure.PERMISSION
        else -> LocationFailure.UNAVAILABLE
    }
    return failure.payload(error.message ?: "Location operation failed")
}

/** `Location::requestServices()` result, `Pam\Native\LocationServicesResult` on the PHP side. */
internal enum class LocationServicesResult(val wire: Long) {
    ENABLED(1),
    DENIED(2),
    UNAVAILABLE(3),
    ;

    companion object {
        /** Result of Play Services' "turn on location" resolution activity. */
        fun fromResolution(resultCode: Int): LocationServicesResult =
            if (resultCode == Activity.RESULT_OK) ENABLED else DENIED
    }
}

internal fun isFreshLocation(timeMs: Long, nowMs: Long, maximumAgeMs: Long): Boolean =
    maximumAgeMs > 0 && nowMs - timeMs <= maximumAgeMs

/**
 * Whether a call asks the provider for its most precise fix (0.2.0). The plugin
 * declares only ACCESS_COARSE_LOCATION, so an app that wants precision declares
 * ACCESS_FINE_LOCATION itself: `highAccuracy: true` without it is a configuration
 * error, not a fix that quietly comes back approximate. Without a request the fix
 * is as precise as the manifest allows. A user who granted only approximate
 * location is no error: the position comes back with `precise` false.
 */
internal fun highAccuracyFor(requested: Boolean?, fineDeclared: Boolean): Boolean {
    if (requested == true && !fineDeclared) {
        throw LocationException(LocationFailure.PERMISSION, FINE_LOCATION_NOT_DECLARED)
    }
    return requested ?: fineDeclared
}

internal const val FINE_LOCATION_NOT_DECLARED =
    "highAccuracy needs android.permission.ACCESS_FINE_LOCATION: add it to \"android.permissions\" in pam-native.json"

/** The fused provider's priority for a call (the LocationManager path orders its providers the same way). */
internal fun locationPriority(highAccuracy: Boolean): Int =
    if (highAccuracy) Priority.PRIORITY_HIGH_ACCURACY else Priority.PRIORITY_BALANCED_POWER_ACCURACY
