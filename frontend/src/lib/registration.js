/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

/** Primary sign-in methods that count toward the site's minimum. */
export const PRIMARY_METHODS = ['password', 'email', 'oauth']

/** Normalize the registration payload from the server, with legacy defaults. */
export function resolveRegistrationMethods(registration, providers = [], legacyPasswordRegistration = true) {
  const entry = registration?.methods || {}
  return {
    password: entry.password ?? legacyPasswordRegistration,
    email: entry.email ?? true,
    oauth: entry.oauth ?? providers.length > 0,
  }
}

/** Count the chosen primary methods; TOTP and recovery codes are not included. */
export function primaryMethodCount(chosen) {
  return PRIMARY_METHODS.reduce((count, method) => count + (chosen?.[method] ? 1 : 0), 0)
}

export function minimumSignInMethods(min) {
  return Math.max(1, Number(min) || 1)
}

/** The sign-up form can only rely on email when the user skips the password. */
export function canSignUpWithoutPassword(methods, min) {
  return Boolean(methods?.email) && minimumSignInMethods(min) <= 1
}

/** Email is optional only when the site allows it and another primary sign-in method remains. */
export function emailCanBeSkipped(registration, { isChild = false, noPassword = false } = {}) {
  return (registration?.emailRequired ?? true) === false && !isChild && !noPassword
}

/** Whether the site asks for an explicit acknowledgement before an optional email is skipped. */
export function emailSkipConfirmEnabled(registration) {
  return (registration?.emailSkipConfirm ?? true) !== false
}
